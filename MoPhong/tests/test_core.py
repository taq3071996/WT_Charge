"""Kiểm thử Core mô phỏng. Chạy: python -m unittest discover -s tests -v (trong thư mục MoPhong)."""

from __future__ import annotations

import base64
import json
import random
import sys
import tempfile
import threading
import time
import unittest
import urllib.error
import urllib.request
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent))

from wtcore.config import Config  # noqa: E402
from wtcore.http_api import app_key, make_server  # noqa: E402
from wtcore.quota import LocalQuota, QuotaError  # noqa: E402
from wtcore.simulator import ChargingError, Simulator, parse_qr  # noqa: E402
from wtcore.store import Store  # noqa: E402


class Clock:
    def __init__(self, t: float | None = None):
        self.t = t if t is not None else time.time()

    def __call__(self) -> float:
        return self.t

    def advance(self, seconds: float, sim: Simulator | None = None, step: float = 0.5) -> None:
        end = self.t + seconds
        while self.t < end:
            self.t = min(end, self.t + step)
            if sim:
                sim.tick()


def make_sim(tmp: str, **overrides) -> tuple[Simulator, Clock]:
    cfg = Config(state_file=str(Path(tmp) / "state.json"), **overrides)
    store = Store(cfg.state_path)
    clock = Clock()
    sim = Simulator(cfg, store, LocalQuota(store, clock), clock=clock, rng=random.Random(1))
    return sim, clock


class CoreTest(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.sim, self.clock = make_sim(self.tmp.name)
        self.an = self.sim.store.account_by_email("an@wtcharge.test")
        self.chi = self.sim.store.account_by_email("chi@wtcharge.test")
        # Một trạm còn cổng trống để thử.
        self.station = next(s["code"] for s in self.sim.stations.values()
                            if self.sim.connectors[(s["code"], s["total_ports"])]["status"] == "Available")
        self.port = self.sim.stations[self.station]["total_ports"]

    def tearDown(self):
        self.tmp.cleanup()

    def start(self, user=None, key="k1"):
        return self.sim.start_session(user or self.an, self.station, self.port, key)

    def test_loads_100_stations_from_csv(self):
        self.assertEqual(len(self.sim.stations), 100)

    def test_parse_qr(self):
        self.assertEqual(parse_qr("WTC:STN_001:2"), ("STN_001", 2))
        self.assertIsNone(parse_qr("https://example.com"))
        self.assertIsNone(parse_qr("WTC:STN_001"))

    def test_full_session_deducts_once(self):
        before = self.sim.remaining_wh(self.an["id"])
        s = self.start()
        self.assertEqual(s["status"], "pending")
        self.clock.advance(3, self.sim)  # tự cắm súng sau 2 giây
        self.assertEqual(s["status"], "charging")
        self.clock.advance(5, self.sim)
        self.assertGreater(s["wh"], 0)

        done = self.sim.stop_session(self.an, s["id"])
        self.assertEqual(done["status"], "completed")
        self.assertEqual(done["sync"], "synced")
        used = done["deducted_wh"]
        self.assertEqual(used, done["wh"])
        self.assertEqual(self.sim.remaining_wh(self.an["id"]), before - used)

        # Dừng lần hai và đồng bộ lại: không trừ thêm.
        self.sim.stop_session(self.an, s["id"])
        self.sim.sync(s["id"])
        self.assertEqual(self.sim.remaining_wh(self.an["id"]), before - used)

    def test_double_click_start_returns_same_session(self):
        a = self.start(key="same")
        b = self.start(key="same")
        self.assertEqual(a["id"], b["id"])
        self.assertEqual(len(self.sim.store.data["sessions"]), 1)

    def test_one_active_session_per_user_and_per_connector(self):
        self.start()
        with self.assertRaises(ChargingError):
            self.start(key="k2")  # cùng khách, phiên thứ hai
        binh = self.sim.store.account_by_email("binh@wtcharge.test")
        with self.assertRaises(ChargingError):
            self.start(user=binh, key="b1")  # cùng cổng, khách khác

    def test_no_quota_cannot_start(self):
        with self.assertRaises(ChargingError) as ctx:
            self.start(user=self.chi)
        self.assertEqual(ctx.exception.status, 422)

    def test_auto_stop_when_quota_reached_and_never_negative(self):
        self.sim.quota.topup(self.chi["id"], 1.5)
        s = self.start(user=self.chi)
        self.clock.advance(120, self.sim)
        self.assertEqual(s["status"], "completed")
        self.assertEqual(s["stop_reason"], "quota_reached")
        self.assertEqual(s["deducted_wh"], 1500)
        self.assertEqual(s["excess_wh"], 0)
        self.assertEqual(self.sim.remaining_wh(self.chi["id"]), 0)

    def test_expiring_package_used_first(self):
        packages = self.sim.store.data["packages"]
        self.sim.quota.topup(self.an["id"], 10, days=2)  # gói mới nhưng hết hạn sớm hơn
        soon = packages[-1]
        s = self.start()
        self.clock.advance(3, self.sim)
        self.clock.advance(4, self.sim)
        self.sim.stop_session(self.an, s["id"])
        used = s["deducted_wh"]
        self.assertEqual(soon["remaining_wh"], max(0, 10_000 - used))

    def test_start_timeout_when_not_plugged(self):
        sim, clock = make_sim(self.tmp.name + "x", auto_plug=False, start_timeout_seconds=10)
        an = sim.store.account_by_email("an@wtcharge.test")
        s = sim.start_session(an, self.station, self.port, "t1")
        clock.advance(11, sim)
        self.assertEqual(s["status"], "failed")
        self.assertEqual(s["stop_reason"], "start_timeout")
        self.assertEqual(s["sync"], "none")
        self.assertEqual(sim.connectors[(self.station, self.port)]["status"], "Available")

    def test_unplug_and_fault_stop_the_session(self):
        s = self.start()
        self.clock.advance(4, self.sim)
        self.sim.sim_action(self.station, self.port, "unplug")
        self.assertEqual(s["stop_reason"], "cable_unplugged")
        self.assertEqual(s["sync"], "synced")

        s2 = self.start(key="k2")
        self.clock.advance(4, self.sim)
        self.sim.sim_action(self.station, self.port, "fault")
        self.assertEqual(s2["stop_reason"], "connector_fault")
        self.assertEqual(self.sim.connectors[(self.station, self.port)]["status"], "Faulted")
        with self.assertRaises(ChargingError):
            self.start(key="k3")
        self.sim.sim_action(self.station, self.port, "recover")
        self.start(key="k3")

    def test_failed_sync_is_retried_without_double_deduction(self):
        real = self.sim.quota
        calls = {"n": 0}

        class Flaky:
            name = "laravel"

            def remaining_wh(self, uid):
                return real.remaining_wh(uid)

            def record(self, payload):
                calls["n"] += 1
                if calls["n"] == 1:
                    raise QuotaError("web tạm thời không chạy")
                return real.record(payload)

            def health(self):
                return {"ok": True, "label": "flaky"}

        self.sim.quota = Flaky()
        before = real.remaining_wh(self.an["id"])
        s = self.start()
        self.clock.advance(4, self.sim)
        self.sim.stop_session(self.an, s["id"])
        self.assertEqual(s["sync"], "pending")
        self.assertEqual(real.remaining_wh(self.an["id"]), before)
        self.sim.sync_pending()
        self.sim.sync_pending()
        self.assertEqual(s["sync"], "synced")
        self.assertEqual(real.remaining_wh(self.an["id"]), before - s["wh"])

    def test_restart_finishes_running_session(self):
        s = self.start()
        self.clock.advance(4, self.sim)
        self.sim.store.save(force=True)
        sim2 = Simulator(self.sim.cfg, Store(self.sim.cfg.state_path), None, clock=self.clock)
        sim2.quota = LocalQuota(sim2.store, self.clock)
        restored = sim2.session(s["id"])
        self.assertEqual(restored["status"], "completed")
        self.assertEqual(restored["stop_reason"], "core_restart")
        sim2.sync_pending()
        self.assertEqual(restored["sync"], "synced")


class HttpTest(unittest.TestCase):
    """Gọi API thật qua HTTP như App sẽ làm."""

    @classmethod
    def setUpClass(cls):
        cls.tmp = tempfile.TemporaryDirectory()
        cls.sim, cls.clock = make_sim(cls.tmp.name)
        cls.server = make_server(cls.sim, "127.0.0.1", 0)
        cls.base = f"http://127.0.0.1:{cls.server.server_address[1]}"
        threading.Thread(target=cls.server.serve_forever, daemon=True).start()

    @classmethod
    def tearDownClass(cls):
        cls.server.shutdown()
        cls.server.server_close()
        cls.tmp.cleanup()

    def call(self, method, path, body=None, token=None):
        req = urllib.request.Request(self.base + path, method=method,
                                     data=json.dumps(body).encode() if body is not None else None,
                                     headers={"Content-Type": "application/json",
                                              **({"Authorization": f"Bearer {token}"} if token else {})})
        try:
            with urllib.request.urlopen(req) as r:
                return r.status, json.loads(r.read())
        except urllib.error.HTTPError as e:
            return e.code, json.loads(e.read())

    def test_app_flow(self):
        status, body = self.call("POST", "/api/auth/login", {"email": "an@wtcharge.test", "password": "sai"})
        self.assertEqual(status, 422)
        status, body = self.call("POST", "/api/auth/login", {"email": "an@wtcharge.test", "password": "demo12345"})
        self.assertEqual(status, 200)
        token = body["token"]

        self.assertEqual(self.call("GET", "/api/me")[0], 401)
        status, me = self.call("GET", "/api/me", token=token)
        self.assertEqual(me["remaining_kwh"], 82.5)

        station = next(s for s in self.sim.stations.values() if s["status"] == "available")
        status, info = self.call("POST", "/api/qr/resolve", {"text": f"WTC:{station['code']}:{station['total_ports']}"}, token)
        self.assertEqual(status, 200, info)
        self.assertTrue(info["data"]["can_start"], info)
        self.assertEqual(self.call("POST", "/api/qr/resolve", {"text": "hello"}, token)[0], 422)
        self.assertEqual(self.call("GET", "/api/connectors/NOPE/1", token=token)[0], 404)

        status, started = self.call("POST", "/api/sessions", {
            "station_code": station["code"], "connector": station["total_ports"], "idempotency_key": "x1"}, token)
        self.assertEqual(status, 201, started)
        sid = started["data"]["id"]
        self.clock.advance(5, self.sim)
        status, live = self.call("GET", f"/api/sessions/{sid}", token=token)
        self.assertEqual(live["data"]["status"], "charging")

        status, done = self.call("POST", f"/api/sessions/{sid}/stop", token=token)
        self.assertEqual(done["data"]["status"], "completed")
        self.assertEqual(done["data"]["sync"], "synced")
        self.assertAlmostEqual(done["data"]["remaining_kwh"], 82.5 - done["data"]["deducted_kwh"], places=3)

        status, hist = self.call("GET", "/api/my/sessions", token=token)
        self.assertEqual(hist["data"][0]["id"], sid)

        # Khách khác không xem được phiên của An.
        status, body = self.call("POST", "/api/auth/login", {"email": "binh@wtcharge.test", "password": "demo12345"})
        self.assertEqual(self.call("GET", f"/api/sessions/{sid}", token=body["token"])[0], 404)

    def test_dashboard_state(self):
        status, state = self.call("GET", "/api/sim/state")
        self.assertEqual(status, 200)
        self.assertEqual(len(state["stations"]), 100)
        self.assertEqual(state["mode"], "standalone")


class FakeWebQuota(LocalQuota):
    """Giữ kWh cục bộ nhưng đóng vai web, để thử phần nhận người dùng ở chế độ laravel."""

    name = "laravel"


class AppGatewayTest(HttpTest):
    """Chế độ laravel: Core chỉ tin người dùng do máy chủ App gửi kèm khóa đúng."""

    KEY = "khoa-phien-sac"

    @classmethod
    def setUpClass(cls):
        super().setUpClass()
        cls.sim.quota = FakeWebQuota(cls.sim.store, cls.clock)
        cls.sim.cfg.internal_sessions_key = cls.KEY

    def app_call(self, method, path, body=None, user=2, key=None):
        info = {"id": user, "email": f"khach{user}@web.test", "name": "Khách Mới", "role": "customer", "battery_kwh": 50}
        headers = {"Content-Type": "application/json", "X-App-Key": app_key(self.KEY) if key is None else key}
        if user:
            headers["X-App-User"] = base64.b64encode(json.dumps(info).encode()).decode()
        req = urllib.request.Request(self.base + path, method=method, headers=headers,
                                     data=json.dumps(body).encode() if body is not None else None)
        try:
            with urllib.request.urlopen(req) as r:
                return r.status, json.loads(r.read())
        except urllib.error.HTTPError as e:
            return e.code, json.loads(e.read())

    def test_app_flow(self):
        code, no = next((c["station_code"], c["no"]) for c in self.sim.connectors.values() if c["status"] == "Available")
        body = {"station_code": code, "connector": no, "idempotency_key": "app-1"}
        status, s = self.app_call("POST", "/api/sessions", body)
        self.assertEqual(status, 201, s)
        self.assertEqual(s["data"]["battery_kwh"], 50)
        self.assertEqual(self.app_call("POST", "/api/sessions", body)[1]["data"]["id"], s["data"]["id"])
        self.assertEqual(self.app_call("GET", "/api/my/active-session")[1]["data"]["id"], s["data"]["id"])
        self.assertEqual(self.app_call("GET", f"/api/sessions/{s['data']['id']}", user=3)[0], 404)
        self.assertEqual(self.app_call("POST", f"/api/sessions/{s['data']['id']}/stop")[0], 200)
        self.assertIsNone(self.app_call("GET", "/api/my/active-session")[1]["data"])

    def test_rejects_wrong_key_and_own_login(self):
        self.assertEqual(self.app_call("GET", "/api/my/active-session", key="sai")[0], 401)
        self.assertEqual(self.app_call("GET", "/api/my/active-session", key="")[0], 401)
        self.assertEqual(self.app_call("GET", "/api/my/active-session", user=None)[0], 401)
        self.assertEqual(self.call("GET", "/api/stations")[0], 401)
        status, _ = self.call("POST", "/api/auth/login", {"email": "an@wtcharge.test", "password": "demo12345"})
        self.assertEqual(status, 403)

    def test_dashboard_state(self):
        self.app_call("GET", "/api/my/active-session", user=77)
        self.assertIn("khach77@web.test", [a["email"] for a in self.sim.dashboard_state()["accounts"]])

    def test_guest_sees_stations(self):
        status, body = self.app_call("GET", "/api/stations", user=None)
        self.assertEqual((status, len(body["data"])), (200, 100))
        status, body = self.app_call("GET", f"/api/stations/{body['data'][0]['code']}", user=None)
        self.assertEqual(status, 200)
        self.assertNotIn("session_id", body["data"]["connectors"][0])


if __name__ == "__main__":
    unittest.main()
