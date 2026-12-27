"""Nơi giữ số kWh của khách.

- LocalQuota: dữ liệu nằm trong data/state.json, dùng khi web chưa chạy.
- LaravelQuota: gọi 2 API nội bộ của web (PR #12 của Mai), nên app và web dùng chung CSDL:
    GET  /api/internal/users/{id}/quota        -> {"max_kwh": 82.5}
    POST /api/internal/charging-sessions       -> trừ kWh, gửi lặp cùng session_code không trừ hai lần

Cả hai tính bằng Wh (số nguyên) để không bị sai số của số thực.
"""

from __future__ import annotations

import json
import time
import urllib.error
import urllib.request
from datetime import datetime, timezone

from .store import Store


class QuotaError(Exception):
    """Không hỏi được / không ghi được kWh. Phiên sẽ chờ đồng bộ lại."""


def iso(ts: float) -> str:
    return datetime.fromtimestamp(ts, tz=timezone.utc).astimezone().isoformat(timespec="seconds")


class LocalQuota:
    name = "standalone"

    def __init__(self, store: Store, clock=time.time):
        self.store = store
        self.clock = clock

    def _usable(self, user_id: int, at: float) -> list[dict]:
        rows = [p for p in self.store.data["packages"]
                if p["user_id"] == user_id and p["remaining_wh"] > 0 and p["expires_at"] > at]
        return sorted(rows, key=lambda p: (p["expires_at"], p["id"]))

    def remaining_wh(self, user_id: int) -> int:
        with self.store.lock:
            return sum(p["remaining_wh"] for p in self._usable(user_id, self.clock()))

    def record(self, payload: dict) -> dict:
        """Trừ kWh: gói sắp hết hạn trừ trước, xét hạn tại lúc BẮT ĐẦU sạc (giống QuotaService)."""
        with self.store.lock:
            left = int(payload["wh"])
            for package in self._usable(payload["user_id"], payload["started_ts"]):
                if left == 0:
                    break
                take = min(package["remaining_wh"], left)
                package["remaining_wh"] -= take
                left -= take
            self.store.mark()
            return {
                "deducted_wh": int(payload["wh"]) - left,
                "excess_wh": left,
                "remaining_wh": self.remaining_wh(payload["user_id"]),
            }

    def topup(self, user_id: int, kwh: float, days: int = 30) -> None:
        with self.store.lock:
            pid = self.store.data["next_package_id"]
            self.store.data["next_package_id"] += 1
            self.store.data["packages"].append({
                "id": pid, "user_id": user_id, "name": f"Gói demo {kwh:g} kWh",
                "total_wh": int(kwh * 1000), "remaining_wh": int(kwh * 1000),
                "expires_at": self.clock() + days * 86400,
            })
            self.store.mark()

    def health(self) -> dict:
        return {"ok": True, "label": "Dữ liệu cục bộ (data/state.json)"}


class LaravelQuota:
    name = "laravel"

    def __init__(self, web_url: str, quota_key: str, sessions_key: str, timeout: float = 5.0):
        self.web_url = web_url.rstrip("/")
        self.quota_key = quota_key
        self.sessions_key = sessions_key
        self.timeout = timeout

    def _call(self, method: str, path: str, key: str, body: dict | None = None) -> dict:
        data = json.dumps(body).encode() if body is not None else None
        req = urllib.request.Request(self.web_url + path, data=data, method=method, headers={
            "Accept": "application/json",
            "Content-Type": "application/json",
            "X-Internal-Key": key,
        })
        try:
            with urllib.request.urlopen(req, timeout=self.timeout) as resp:
                return json.loads(resp.read().decode() or "{}")
        except urllib.error.HTTPError as e:
            try:
                message = json.loads(e.read().decode()).get("message", "")
            except Exception:
                message = ""
            raise QuotaError(f"Web trả lỗi {e.code}: {message or e.reason}") from e
        except (urllib.error.URLError, TimeoutError, OSError) as e:
            raise QuotaError(f"Không kết nối được web ({self.web_url}): {e}") from e

    def remaining_wh(self, user_id: int) -> int:
        data = self._call("GET", f"/api/internal/users/{user_id}/quota", self.quota_key)
        return int(round(float(data["max_kwh"]) * 1000))

    def record(self, payload: dict) -> dict:
        data = self._call("POST", "/api/internal/charging-sessions", self.sessions_key, {
            "session_code": payload["session_code"],
            "user_id": payload["user_id"],
            "station_code": payload["station_code"],
            "kwh": round(payload["wh"] / 1000, 3),
            "started_at": iso(payload["started_ts"]),
            "ended_at": iso(payload["ended_ts"]),
        })
        return {
            "deducted_wh": int(round(float(data["deducted_kwh"]) * 1000)),
            "excess_wh": int(round(float(data["excess_kwh"]) * 1000)),
            "remaining_wh": int(round(float(data["remaining_kwh"]) * 1000)),
        }

    def topup(self, user_id: int, kwh: float, days: int = 30) -> None:
        raise QuotaError("Chế độ laravel: mua gói trên web, Core không tự cộng kWh.")

    def health(self) -> dict:
        try:
            req = urllib.request.Request(self.web_url + "/up", method="GET")
            with urllib.request.urlopen(req, timeout=2) as resp:
                ok = resp.status == 200
        except Exception:
            ok = False
        return {"ok": ok, "label": f"Web Laravel {self.web_url}" + ("" if ok else " (không kết nối được)")}
