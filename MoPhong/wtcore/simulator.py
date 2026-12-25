"""Trụ sạc giả lập và Core điều phối phiên sạc.

Mô hình (rút gọn từ OCPP 1.6, xem docs/business-workflow.md):

    App  --(quét QR WTC:STN_001:1)-->  Core  --RemoteStart-->  Trụ
    Trụ  --StatusNotification / StartTransaction / MeterValues / StopTransaction-->  Core
    Core --(trừ kWh: LocalQuota hoặc API nội bộ của web)-->  CSDL

Trạng thái cổng:  Available -> Preparing -> Charging -> Finishing -> Available  (Faulted, Unavailable)
Trạng thái phiên: pending -> charging -> completed   |   pending -> failed
"""

from __future__ import annotations

import csv
import random
import re
import secrets
import threading
import time
from collections import deque
from pathlib import Path

from .config import Config
from .quota import QuotaError
from .store import Store

QR_PATTERN = re.compile(r"^WTC:([A-Za-z0-9_\-]{1,30}):(\d{1,2})$")

CONNECTOR_LABELS = {
    "Available": "Sẵn sàng",
    "Preparing": "Đang chuẩn bị",
    "Charging": "Đang sạc",
    "Finishing": "Đã sạc xong, chờ rút súng",
    "Faulted": "Trụ báo lỗi",
    "Unavailable": "Đang bảo trì",
}

SESSION_LABELS = {
    "pending": "Chờ cắm súng sạc",
    "charging": "Đang sạc",
    "completed": "Hoàn tất",
    "failed": "Thất bại",
}

STOP_LABELS = {
    "user": "Bạn đã bấm dừng sạc",
    "quota_reached": "Đã dùng hết kWh trong gói",
    "vehicle_full": "Xe đã đầy pin",
    "cable_unplugged": "Súng sạc bị rút ra",
    "connector_fault": "Trụ báo lỗi giữa phiên",
    "start_timeout": "Không cắm súng sạc kịp thời gian",
    "core_restart": "Core khởi động lại giữa phiên",
}

ACTIVE = ("pending", "charging")


class ChargingError(Exception):
    def __init__(self, message: str, status: int = 409, extra: dict | None = None):
        super().__init__(message)
        self.status = status
        self.extra = extra or {}


def qr_text(station_code: str, connector: int) -> str:
    return f"WTC:{station_code}:{connector}"


def parse_qr(text: str) -> tuple[str, int] | None:
    m = QR_PATTERN.match(text.strip())
    return (m.group(1), int(m.group(2))) if m else None


def load_stations(path: Path) -> list[dict]:
    if not path.exists():
        # Dự phòng khi chưa có CSV của Nhi.
        rows = [
            {"code": "STN_001", "name": "Trạm mẫu Hà Nội", "province": "Hà Nội", "region": "Bắc",
             "lat": "21.0", "lng": "105.8", "power_kw": "60", "total_ports": "2", "available_ports": "2", "status": "available"},
            {"code": "STN_002", "name": "Trạm mẫu TP.HCM", "province": "TP. Hồ Chí Minh", "region": "Nam",
             "lat": "10.8", "lng": "106.7", "power_kw": "120", "total_ports": "4", "available_ports": "3", "status": "busy"},
        ]
    else:
        with path.open(encoding="utf-8-sig", newline="") as f:
            rows = list(csv.DictReader(f))

    stations = []
    for r in rows:
        stations.append({
            "code": r["code"],
            "name": r["name"],
            "province": r["province"],
            "region": r.get("region", ""),
            "lat": float(r["lat"]),
            "lng": float(r["lng"]),
            "power_kw": float(r["power_kw"]),
            "total_ports": max(1, int(r["total_ports"])),
            "available_ports": int(r.get("available_ports") or r["total_ports"]),
            "status": r.get("status", "available"),
        })
    return stations


class Simulator:
    def __init__(self, cfg: Config, store: Store, quota, clock=time.time, rng: random.Random | None = None):
        self.cfg = cfg
        self.store = store
        self.quota = quota
        self.clock = clock
        self.rng = rng or random.Random()
        self.lock = store.lock
        self.events: deque = deque(maxlen=400)
        self._remaining_cache: dict[int, tuple[float, int | None]] = {}
        self._stop = threading.Event()

        self.stations = {s["code"]: s for s in load_stations(cfg.stations_path)}
        self._build_connectors()
        self._recover_after_restart()

    def _build_connectors(self) -> None:
        self.connectors: dict[tuple[str, int], dict] = {}
        for s in self.stations.values():
            busy = s["total_ports"] - max(0, min(s["available_ports"], s["total_ports"]))
            for no in range(1, s["total_ports"] + 1):
                status = "Available"
                external = False
                if s["status"] == "maintenance":
                    status = "Unavailable"
                elif no <= busy:
                    status, external = "Charging", True  # khách khác đang sạc (dữ liệu CSV)
                self.connectors[(s["code"], no)] = {
                    "station_code": s["code"], "no": no, "status": status,
                    "plugged": external, "session_id": None, "external": external,
                    "unplug_at": None,
                }

    def reset_data(self) -> None:
        """Xóa phiên sạc, đưa kWh và trạng thái trụ về như lúc đầu."""
        with self.lock:
            self.store.reset()
            self._build_connectors()
            self._remaining_cache.clear()
            self.events.clear()
            self.event("•", "Đã đặt lại dữ liệu mô phỏng")

    # ------------------------------------------------------------------ tiện ích

    def event(self, direction: str, message: str, station: str | None = None) -> None:
        self.events.appendleft({"t": self.clock(), "dir": direction, "msg": message, "station": station})

    def session(self, session_id: int) -> dict | None:
        return next((s for s in self.store.data["sessions"] if s["id"] == session_id), None)

    def connector(self, station_code: str, no: int) -> dict:
        c = self.connectors.get((station_code, no))
        if c is None:
            raise ChargingError(f"Không có cổng {no} ở trạm {station_code}. Kiểm tra lại mã QR.", 404)
        return c

    def _set_status(self, c: dict, status: str) -> None:
        if c["status"] != status:
            c["status"] = status
            self.event("←", f"StatusNotification cổng {c['no']}: {status}", c["station_code"])

    def remaining_wh(self, user_id: int, max_age: float = 0.0) -> int:
        """kWh còn lại (Wh). max_age > 0 thì dùng lại kết quả gần đây, tránh gọi web liên tục."""
        cached = self._remaining_cache.get(user_id)
        if cached and max_age and self.clock() - cached[0] < max_age and cached[1] is not None:
            return cached[1]
        value = self.quota.remaining_wh(user_id)
        self._remaining_cache[user_id] = (self.clock(), value)
        return value

    def active_session_for(self, user_id: int) -> dict | None:
        return next((s for s in self.store.data["sessions"]
                     if s["user_id"] == user_id and s["status"] in ACTIVE), None)

    # ------------------------------------------------------------------ khôi phục

    def _recover_after_restart(self) -> None:
        with self.lock:
            for s in self.store.data["sessions"]:
                s.pop("_syncing", None)
                if s["status"] == "pending":
                    s.update(status="failed", stop_reason="core_restart", ended_ts=self.clock())
                elif s["status"] == "charging":
                    # Công tơ đã lưu lần cuối vẫn còn: kết thúc phiên bằng số đó rồi trừ kWh.
                    s.update(status="completed", stop_reason="core_restart",
                             ended_ts=s.get("last_tick") or self.clock(), sync="pending")
                    s["wh"] = int(round(s["wh"]))
            self.store.mark()

    # ------------------------------------------------------------------ app gọi

    def connector_info(self, user: dict, station_code: str, no: int) -> dict:
        station = self.stations.get(station_code)
        if station is None:
            raise ChargingError(f"Không tìm thấy trạm {station_code}. Kiểm tra lại mã QR.", 404)
        with self.lock:
            c = self.connector(station_code, no)
            mine = self.active_session_for(user["id"])
            available, reason = self._can_start(c, user, mine)
            view = {
                "station": self.station_view(station),
                "connector": self.connector_view(c),
                "can_start": available,
                "reason": reason,
                "active_session_id": mine["id"] if mine else None,
                "qr": qr_text(station_code, no),
            }
        try:
            view["remaining_kwh"] = self.remaining_wh(user["id"]) / 1000
        except QuotaError as e:
            view["remaining_kwh"] = None
            view["can_start"] = False
            view["reason"] = str(e)
        if view["can_start"] and view["remaining_kwh"] is not None and view["remaining_kwh"] <= 0:
            view["can_start"] = False
            view["reason"] = "Bạn đã hết kWh. Hãy mua thêm gói trên web WT Charge."
        return view

    def _can_start(self, c: dict, user: dict, mine: dict | None) -> tuple[bool, str | None]:
        if user["role"] == "admin":
            return False, "Tài khoản quản trị không dùng để sạc."
        if mine and not (mine["station_code"] == c["station_code"] and mine["connector"] == c["no"]):
            return False, f"Bạn đang có phiên sạc khác ở {mine['station_code']} cổng {mine['connector']}."
        if c["session_id"] and (not mine or c["session_id"] != mine["id"]):
            return False, "Cổng này đang được người khác dùng."
        if c["status"] in ("Available", "Preparing") and not c["external"]:
            return True, None
        return False, f"Cổng đang ở trạng thái: {CONNECTOR_LABELS.get(c['status'], c['status'])}."

    def start_session(self, user: dict, station_code: str, no: int, idempotency_key: str) -> dict:
        if not idempotency_key or len(idempotency_key) > 80:
            raise ChargingError("Thiếu idempotency_key.", 422)

        with self.lock:
            # Bấm "Bắt đầu" hai lần (cùng khóa) thì trả lại đúng phiên đã tạo.
            for s in self.store.data["sessions"]:
                if s["user_id"] == user["id"] and s["idempotency_key"] == idempotency_key:
                    return s

        # Hỏi kWh còn lại NGOÀI khóa: ở chế độ laravel đây là một lời gọi HTTP.
        try:
            limit_wh = self.remaining_wh(user["id"])
        except QuotaError as e:
            raise ChargingError(str(e), 503)
        if limit_wh <= 0:
            raise ChargingError("Bạn đã hết kWh. Hãy mua thêm gói trên web WT Charge.", 422)

        with self.lock:
            for s in self.store.data["sessions"]:
                if s["user_id"] == user["id"] and s["idempotency_key"] == idempotency_key:
                    return s
            if station_code not in self.stations:
                raise ChargingError(f"Không tìm thấy trạm {station_code}.", 404)
            c = self.connector(station_code, no)
            mine = self.active_session_for(user["id"])
            if mine:
                raise ChargingError("Bạn đang có một phiên sạc chưa kết thúc.", 409, {"session_id": mine["id"]})
            ok, reason = self._can_start(c, user, None)
            if not ok:
                raise ChargingError(reason or "Không bắt đầu được.", 409)

            now = self.clock()
            sid = self.store.data["next_session_id"]
            self.store.data["next_session_id"] += 1
            battery = float(user.get("battery_kwh") or 60)
            soc = round(self.rng.uniform(15, 45), 1)
            s = {
                "id": sid,
                # Mã gửi sang web phải duy nhất mãi mãi, kể cả khi reset dữ liệu Core.
                "code": f"CORE-{sid:06d}-{secrets.token_hex(4)}",
                "user_id": user["id"],
                "station_code": station_code,
                "connector": no,
                "status": "pending",
                "idempotency_key": idempotency_key,
                "created_ts": now,
                "started_ts": None,
                "ended_ts": None,
                "plug_deadline": now + self.cfg.start_timeout_seconds,
                "last_tick": None,
                "wh": 0.0,
                "power_kw": 0.0,
                "battery_kwh": battery,
                "soc_start": soc,
                "soc": soc,
                "limit_wh": limit_wh,
                "stop_reason": None,
                "sync": "none",
                "sync_error": None,
                "sync_attempts": 0,
                "deducted_wh": None,
                "excess_wh": None,
                "remaining_wh": None,
                "next_meter_log": 0,
            }
            self.store.data["sessions"].append(s)
            c["session_id"] = sid
            self.event("•", f"App: {user['email']} quét QR {qr_text(station_code, no)}, còn {limit_wh / 1000:g} kWh", station_code)
            self.event("→", f"RemoteStartTransaction cổng {no} (phiên #{sid})", station_code)
            self._set_status(c, "Preparing")
            self.store.mark()
            return s

    def stop_session(self, user: dict | None, session_id: int, reason: str = "user") -> dict:
        with self.lock:
            s = self.session(session_id)
            if s is None or (user is not None and s["user_id"] != user["id"]):
                raise ChargingError("Không tìm thấy phiên sạc.", 404)
            if s["status"] in ("completed", "failed"):
                return s  # dừng lần hai: trả kết quả cũ, không trừ thêm
            if user is not None:
                self.event("→", f"RemoteStopTransaction phiên #{s['id']}", s["station_code"])
            self._finish(s, reason)
        self.sync(session_id)
        return self.session(session_id)

    # ------------------------------------------------------------------ vòng lặp của trụ

    def tick(self) -> None:
        now = self.clock()
        finished: list[int] = []
        with self.lock:
            for c in self.connectors.values():
                if c["status"] == "Finishing" and c["unplug_at"] and now >= c["unplug_at"]:
                    c["plugged"] = False
                    c["unplug_at"] = None
                    self._set_status(c, "Available")

            for s in self.store.data["sessions"]:
                if s["status"] == "pending":
                    c = self.connectors[(s["station_code"], s["connector"])]
                    if self.cfg.auto_plug and not c["plugged"] and now - s["created_ts"] >= self.cfg.auto_plug_seconds:
                        c["plugged"] = True
                        self.event("←", f"Khách cắm súng vào cổng {c['no']}", c["station_code"])
                    if c["plugged"]:
                        s.update(status="charging", started_ts=now, last_tick=now)
                        self._set_status(c, "Charging")
                        self.event("←", f"StartTransaction phiên #{s['id']}, meterStart = 0 Wh", s["station_code"])
                        self.store.mark()
                    elif now >= s["plug_deadline"]:
                        s.update(status="failed", stop_reason="start_timeout", ended_ts=now)
                        c["session_id"] = None
                        self._set_status(c, "Available")
                        self.event("!", f"Phiên #{s['id']} thất bại: không cắm súng, không trừ kWh", s["station_code"])
                        self.store.mark()

                elif s["status"] == "charging":
                    if self._advance(s, now):
                        finished.append(s["id"])
        for sid in finished:
            self.sync(sid)

    def _advance(self, s: dict, now: float) -> bool:
        """Tăng công tơ. Trả True nếu phiên vừa tự dừng."""
        dt = max(0.0, now - s["last_tick"])
        s["last_tick"] = now
        station = self.stations[s["station_code"]]
        power = station["power_kw"]
        if s["soc"] >= 80:
            power *= 0.35  # pin trên 80% thì xe tự giảm công suất, giống xe thật
        s["power_kw"] = round(power, 1)

        battery_wh = s["battery_kwh"] * 1000
        add = power * 1000 * dt / 3600 * self.cfg.speedup
        room_vehicle = max(0.0, (100 - s["soc"]) / 100 * battery_wh)
        room_quota = max(0.0, s["limit_wh"] - s["wh"])
        add = min(add, room_vehicle, room_quota)
        s["wh"] += add
        s["soc"] = min(100.0, s["soc"] + add / battery_wh * 100)
        self.store.mark()

        if now >= s["next_meter_log"]:
            s["next_meter_log"] = now + 5
            self.event("←", f"MeterValues phiên #{s['id']}: {s['wh'] / 1000:.2f} kWh, {s['power_kw']:g} kW, pin {s['soc']:.0f}%", s["station_code"])

        if s["limit_wh"] - s["wh"] < 0.5:
            self.event("→", f"Core tự dừng phiên #{s['id']}: chạm hết kWh của gói", s["station_code"])
            self._finish(s, "quota_reached")
            return True
        if s["soc"] >= 99.95:
            self._finish(s, "vehicle_full")
            return True
        return False

    def _finish(self, s: dict, reason: str) -> None:
        now = self.clock()
        c = self.connectors[(s["station_code"], s["connector"])]
        c["session_id"] = None
        if s["status"] == "pending":
            s.update(status="failed", stop_reason=reason, ended_ts=now)
            self._set_status(c, "Faulted" if reason == "connector_fault" else ("Preparing" if c["plugged"] else "Available"))
            self.event("!", f"Phiên #{s['id']} hủy trước khi sạc, không trừ kWh", s["station_code"])
        else:
            if s["last_tick"] and now > s["last_tick"]:
                self._advance_without_stop(s, now)
            s.update(status="completed", stop_reason=reason, ended_ts=now, power_kw=0.0, sync="pending")
            s["wh"] = int(round(s["wh"]))
            self.event("←", f"StopTransaction phiên #{s['id']}: {s['wh'] / 1000:.3f} kWh ({STOP_LABELS.get(reason, reason)})", s["station_code"])
            if reason == "connector_fault":
                self._set_status(c, "Faulted")
            elif c["plugged"]:
                self._set_status(c, "Finishing")
                c["unplug_at"] = now + 4 if self.cfg.auto_plug else None
            else:
                self._set_status(c, "Available")
        self.store.mark()

    def _advance_without_stop(self, s: dict, now: float) -> None:
        dt = now - s["last_tick"]
        s["last_tick"] = now
        add = s["power_kw"] * 1000 * dt / 3600 * self.cfg.speedup
        add = min(add, max(0.0, s["limit_wh"] - s["wh"]), max(0.0, (100 - s["soc"]) / 100 * s["battery_kwh"] * 1000))
        s["wh"] += add
        s["soc"] = min(100.0, s["soc"] + add / (s["battery_kwh"] * 1000) * 100)

    # ------------------------------------------------------------------ trừ kWh

    def sync(self, session_id: int) -> None:
        """Ghi phiên đã xong vào nơi giữ kWh. Gọi lặp an toàn: chỉ trừ một lần."""
        with self.lock:
            s = self.session(session_id)
            if s is None or s["sync"] != "pending" or s.get("_syncing"):
                return
            s["_syncing"] = True
            payload = {
                "session_code": s["code"], "user_id": s["user_id"], "station_code": s["station_code"],
                "wh": int(s["wh"]), "started_ts": s["started_ts"], "ended_ts": s["ended_ts"],
            }
        try:
            result = self.quota.record(payload)
        except QuotaError as e:
            with self.lock:
                s["_syncing"] = False
                s["sync_attempts"] += 1
                s["sync_error"] = str(e)
                self.event("!", f"Chưa trừ được kWh phiên #{s['id']}, sẽ thử lại: {e}", s["station_code"])
                self.store.mark()
            return
        with self.lock:
            s.pop("_syncing", None)
            s.update(sync="synced", sync_error=None, **result)
            self._remaining_cache.pop(s["user_id"], None)
            where = "web" if self.quota.name == "laravel" else "CSDL cục bộ"
            self.event("⇄", f"Đã trừ {result['deducted_wh'] / 1000:.3f} kWh phiên #{s['id']} vào {where}, còn {result['remaining_wh'] / 1000:.3f} kWh", s["station_code"])
            self.store.mark()

    def sync_pending(self) -> None:
        with self.lock:
            ids = [s["id"] for s in self.store.data["sessions"] if s["sync"] == "pending"]
        for sid in ids:
            self.sync(sid)

    # ------------------------------------------------------------------ chạy nền

    def run_forever(self) -> None:
        last_save = last_sync = 0.0
        while not self._stop.is_set():
            try:
                self.tick()
                now = time.time()
                if now - last_sync > 10:
                    last_sync = now
                    self.sync_pending()
                if now - last_save > 3:
                    last_save = now
                    self.store.save()
            except Exception as e:  # không để luồng nền chết vì một lỗi
                self.event("!", f"Lỗi vòng lặp: {e}")
            self._stop.wait(self.cfg.tick_seconds)
        self.store.save()

    def stop(self) -> None:
        self._stop.set()

    # ------------------------------------------------------------------ trang điều khiển trụ

    def sim_action(self, station_code: str, no: int, action: str) -> dict:
        stopped = None
        with self.lock:
            c = self.connector(station_code, no)
            s = self.session(c["session_id"]) if c["session_id"] else None
            if action == "plug":
                if c["status"] in ("Faulted", "Unavailable") or c["external"]:
                    raise ChargingError("Cổng này không cắm được lúc này.")
                c["plugged"] = True
                self.event("←", f"Khách cắm súng vào cổng {no}", station_code)
                if c["status"] == "Available":
                    self._set_status(c, "Preparing")
            elif action == "unplug":
                c["plugged"] = False
                c["unplug_at"] = None
                self.event("←", f"Súng sạc cổng {no} bị rút", station_code)
                if s and s["status"] == "charging":
                    self._finish(s, "cable_unplugged")
                    stopped = s["id"]
                elif c["status"] in ("Preparing", "Finishing") and not s:
                    self._set_status(c, "Available")
            elif action == "fault":
                if s:
                    self._finish(s, "connector_fault")
                    stopped = s["id"]
                self._set_status(c, "Faulted")
            elif action == "recover":
                if c["status"] != "Faulted":
                    raise ChargingError("Cổng không ở trạng thái lỗi.")
                c["plugged"] = False
                self._set_status(c, "Available")
            elif action == "occupy":
                if c["status"] != "Available" or s:
                    raise ChargingError("Chỉ chiếm được cổng đang trống.")
                c.update(external=True, plugged=True)
                self._set_status(c, "Charging")
            elif action == "free":
                if not c["external"]:
                    raise ChargingError("Cổng không bị khách khác chiếm.")
                c.update(external=False, plugged=False)
                self._set_status(c, "Available")
            else:
                raise ChargingError("Thao tác không hợp lệ.", 422)
            view = self.connector_view(c)
        if stopped:
            self.sync(stopped)
        return view

    # ------------------------------------------------------------------ dữ liệu trả về

    def station_view(self, st: dict) -> dict:
        return {k: st[k] for k in ("code", "name", "province", "region", "lat", "lng", "power_kw", "total_ports", "status")}

    def connector_view(self, c: dict) -> dict:
        return {
            "no": c["no"],
            "status": c["status"],
            "label": "Khách khác đang sạc" if c["external"] else CONNECTOR_LABELS.get(c["status"], c["status"]),
            "plugged": c["plugged"],
            "external": c["external"],
            "session_id": c["session_id"],
            "qr": qr_text(c["station_code"], c["no"]),
        }

    def session_view(self, s: dict) -> dict:
        now = self.clock()
        station = self.stations.get(s["station_code"], {})
        if s["status"] == "charging":
            elapsed = now - s["started_ts"]
        elif s["started_ts"] and s["ended_ts"]:
            elapsed = s["ended_ts"] - s["started_ts"]
        else:
            elapsed = 0
        synced = s["sync"] == "synced"
        kwh = s["wh"] / 1000
        deducted = (s["deducted_wh"] / 1000) if synced else None
        remaining = (s["remaining_wh"] / 1000) if synced else max(0.0, (s["limit_wh"] - s["wh"]) / 1000)
        return {
            "id": s["id"],
            "code": s["code"],
            "station_code": s["station_code"],
            "station_name": station.get("name", s["station_code"]),
            "station_power_kw": station.get("power_kw"),
            "connector": s["connector"],
            "status": s["status"],
            "status_label": SESSION_LABELS[s["status"]],
            "created_at": s["created_ts"],
            "started_at": s["started_ts"],
            "ended_at": s["ended_ts"],
            "plug_deadline": s["plug_deadline"],
            "elapsed_seconds": round(elapsed),
            "simulated_minutes": round(elapsed * self.cfg.speedup / 60),
            "kwh": round(kwh, 3),
            "power_kw": s["power_kw"],
            "soc": round(s["soc"], 1),
            "soc_start": s["soc_start"],
            "battery_kwh": s["battery_kwh"],
            "limit_kwh": round(s["limit_wh"] / 1000, 3),
            "remaining_kwh": round(remaining, 3),
            "remaining_is_final": synced,
            "deducted_kwh": None if deducted is None else round(deducted, 3),
            "excess_kwh": None if not synced else round(s["excess_wh"] / 1000, 3),
            "value_vnd": int(round((deducted if synced else kwh) * self.cfg.kwh_value_vnd)),
            "stop_reason": s["stop_reason"],
            "stop_reason_label": STOP_LABELS.get(s["stop_reason"]) if s["stop_reason"] else None,
            "sync": s["sync"],
            "sync_error": s["sync_error"],
        }

    def user_sessions(self, user_id: int, limit: int = 30) -> list[dict]:
        with self.lock:
            rows = [s for s in self.store.data["sessions"] if s["user_id"] == user_id]
            rows.sort(key=lambda s: s["id"], reverse=True)
            return [self.session_view(s) for s in rows[:limit]]

    def dashboard_state(self) -> dict:
        with self.lock:
            stations = []
            for st in self.stations.values():
                v = self.station_view(st)
                v["connectors"] = [self.connector_view(self.connectors[(st["code"], n)])
                                   for n in range(1, st["total_ports"] + 1)]
                stations.append(v)
            sessions = [self.session_view(s) for s in sorted(self.store.data["sessions"], key=lambda s: -s["id"])[:25]]
            for row in sessions:
                acc = self.store.account(self.session(row["id"])["user_id"])
                row["user_email"] = acc["email"] if acc else "?"
            accounts = [{"id": a["id"], "email": a["email"], "name": a["name"], "role": a["role"]}
                        for a in self.store.data["accounts"]]
            events = list(self.events)[:120]
        for a in accounts:
            if a["role"] == "admin":
                a["remaining_kwh"] = None
                continue
            try:
                a["remaining_kwh"] = self.remaining_wh(a["id"], max_age=10) / 1000
            except QuotaError:
                a["remaining_kwh"] = None
        counts: dict[str, int] = {}
        for c in self.connectors.values():
            key = "External" if c["external"] else c["status"]
            counts[key] = counts.get(key, 0) + 1
        return {
            "now": self.clock(),
            "mode": self.quota.name,
            "backend": self.quota.health(),
            "speedup": self.cfg.speedup,
            "auto_plug": self.cfg.auto_plug,
            "kwh_value_vnd": self.cfg.kwh_value_vnd,
            "counts": counts,
            "stations": stations,
            "sessions": sessions,
            "accounts": accounts,
            "events": events,
        }
