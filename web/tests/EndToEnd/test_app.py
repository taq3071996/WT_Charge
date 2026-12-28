"""Kiểm thử App qua HTTP thật, cùng với web và Core đang chạy.

    WTC_WEB=http://127.0.0.1:8011 python3 -m unittest discover -s web/tests/EndToEnd -v

Test tạo tài khoản, đơn hàng và phiên sạc mới, nên hãy chạy trên CSDL thử (xem docs/setup/app.md), không chạy trên dữ liệu thật.
"""

from __future__ import annotations

import http.cookiejar
import json
import os
import re
import secrets
import threading
import time
import unittest
import urllib.error
import urllib.parse
import urllib.request

WEB = os.environ.get("WTC_WEB", "http://127.0.0.1:8011")
APP = os.environ.get("WTC_APP", WEB)
PASSWORD = "matkhau123"


class Browser:
    """Một thiết bị: có cookie riêng, tự gửi mã CSRF."""

    def __init__(self, base: str):
        self.base = base
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))

    def raw(self, method: str, path: str, data: bytes | None = None, headers: dict | None = None):
        req = urllib.request.Request(self.base + path, data=data, method=method, headers=headers or {})
        try:
            with self.opener.open(req, timeout=30) as r:
                return r.status, r.read().decode()
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode()

    def api(self, method: str, path: str, body: dict | None = None):
        token = next((urllib.parse.unquote(c.value) for c in self.jar if c.name == "XSRF-TOKEN"), "")
        status, text = self.raw(method, path, json.dumps(body).encode() if body is not None else None,
                                {"Content-Type": "application/json", "Accept": "application/json", "X-XSRF-TOKEN": token})
        return status, json.loads(text)

    def form(self, page: str, action: str, fields: dict):
        """Gửi form của web như người dùng thật."""
        _, html = self.raw("GET", page)
        fields = {"_token": re.search(r'name="_token" value="([^"]+)"', html).group(1), **fields}
        return self.raw("POST", action, urllib.parse.urlencode(fields).encode(),
                        {"Content-Type": "application/x-www-form-urlencoded"})


def new_email() -> str:
    return f"thu-{secrets.token_hex(5)}@wtcharge.test"


def app_user() -> tuple[Browser, str]:
    b, email = Browser(APP), new_email()
    b.api("GET", "/api/app/summary")
    status, body = b.api("POST", "/api/app/register", {
        "name": "Khách Thử", "email": email, "password": PASSWORD, "password_confirmation": PASSWORD, "terms": True})
    assert status == 201, body
    return b, email


def buy(b: Browser, quantity: int = 1) -> str:
    package = b.api("GET", "/api/packages")[1]["data"][0]
    status, cart = b.api("POST", "/api/app/cart", {"package_id": package["id"], "quantity": quantity})
    assert status == 200, cart
    status, body = b.api("POST", "/api/app/checkout", {
        "name": "Khách Thử", "phone": "0901234567", "email": "a@b.vn", "total": cart["total"], "method": "test"})
    assert status == 201 and body["error"] is None, body
    return body["order"]["code"]


def free_port(b: Browser) -> tuple[str, int]:
    for st in b.api("GET", "/api/app/stations")[1]["data"]:
        if st["free_ports"]:
            for c in b.api("GET", f"/api/app/stations/{st['code']}")[1]["data"]["connectors"]:
                if c["status"] == "Available":
                    return st["code"], c["no"]
    raise AssertionError("Không còn cổng trống")


class AccountTest(unittest.TestCase):
    def test_register_on_web_then_use_app(self):
        web, email = Browser(WEB), new_email()
        status, _ = web.form("/register", "/register", {
            "name": "Khách Web", "email": email, "password": PASSWORD, "password_confirmation": PASSWORD, "terms": "1"})
        self.assertEqual(status, 200)

        app = Browser(APP)
        app.api("GET", "/api/app/summary")
        self.assertEqual(app.api("POST", "/api/app/login", {"email": email, "password": "sai-mat-khau"})[0], 422)
        self.assertEqual(app.api("POST", "/api/app/login", {"email": email.upper(), "password": PASSWORD})[0], 200)
        self.assertEqual(app.api("GET", "/api/app/summary")[1]["user"]["name"], "Khách Web")

    def test_register_and_buy_on_app_then_see_on_web(self):
        app, email = app_user()
        code = buy(app)
        web = Browser(WEB)
        web.form("/login", "/login", {"email": email, "password": PASSWORD})
        self.assertIn(code, web.raw("GET", "/purchase-history")[1])

    def test_logout_and_guest_limits(self):
        app, _ = app_user()
        self.assertEqual(app.api("POST", "/api/app/logout")[0], 200)
        self.assertIsNone(app.api("GET", "/api/app/summary")[1]["user"])
        for path in ("cart", "vehicles", "trips", "charging-history", "sessions/1", "connectors/STN_001/1"):
            self.assertEqual(app.api("GET", "/api/app/" + path)[0], 401, path)
        self.assertEqual(app.api("GET", "/api/app/stations")[0], 200)

    def test_csrf_is_required(self):
        app, _ = app_user()
        status, _ = app.raw("POST", "/api/app/logout", b"{}", {"Content-Type": "application/json"})
        self.assertEqual(status, 419)

    def test_admin_cannot_buy_or_charge(self):
        app = Browser(APP)
        app.api("GET", "/api/app/summary")
        self.assertEqual(app.api("POST", "/api/app/login", {"email": "admin@wtcharge.test", "password": "demo12345"})[0], 200)
        self.assertEqual(app.api("GET", "/api/app/cart")[0], 403)
        self.assertEqual(app.api("GET", "/api/app/connectors/STN_001/1")[0], 403)

    def test_vehicles_belong_to_owner(self):
        a, _ = app_user()
        b, _ = app_user()
        car = {"name": "VF 8", "license_plate": "51K-123.45", "battery_kwh": 87.7, "consumption_kwh_per_100km": 18}
        self.assertEqual(a.api("POST", "/api/app/vehicles", {**car, "battery_kwh": 0})[0], 422)
        status, body = a.api("POST", "/api/app/vehicles", car)
        self.assertEqual(status, 201)
        vid = body["data"][0]["id"]
        self.assertEqual(b.api("PUT", f"/api/app/vehicles/{vid}", car)[0], 404)
        self.assertEqual(b.api("DELETE", f"/api/app/vehicles/{vid}")[0], 404)
        self.assertEqual(a.api("PUT", f"/api/app/vehicles/{vid}", {**car, "name": "Xe nhà"})[1]["data"][0]["name"], "Xe nhà")
        self.assertEqual(a.api("DELETE", f"/api/app/vehicles/{vid}")[1]["data"], [])


class ShopTest(unittest.TestCase):
    def test_cart_checkout_and_cancel_rules(self):
        app, _ = app_user()
        pid = app.api("GET", "/api/packages")[1]["data"][0]["id"]
        self.assertEqual(app.api("POST", "/api/app/cart", {"package_id": pid, "quantity": 11})[0], 422)
        self.assertEqual(app.api("POST", "/api/app/cart", {"package_id": pid, "quantity": 2})[1]["count"], 2)
        self.assertEqual(app.api("PATCH", f"/api/app/cart/{pid}", {"quantity": 3})[1]["count"], 3)
        cart = app.api("GET", "/api/app/cart")[1]
        info = {"name": "A", "phone": "0901234567", "email": "a@b.vn", "method": "test"}
        self.assertEqual(app.api("POST", "/api/app/checkout", {**info, "total": 1})[0], 409)
        self.assertEqual(app.api("POST", "/api/app/checkout", {**info, "phone": "abc", "total": cart["total"]})[0], 422)
        if not app.api("GET", "/api/app/summary")[1]["payments"]["vnpay"]:
            self.assertEqual(app.api("POST", "/api/app/checkout", {**info, "method": "vnpay", "total": cart["total"]})[0], 403)
        status, body = app.api("POST", "/api/app/checkout", {**info, "total": cart["total"]})
        self.assertEqual((status, body["order"]["status"]), (201, "paid"))
        self.assertEqual(app.api("GET", "/api/app/cart")[1]["count"], 0)
        self.assertEqual(app.api("POST", "/api/app/checkout", {**info, "total": 0})[0], 409)

        code = body["order"]["code"]
        kwh = app.api("GET", f"/api/orders/{code}")[1]["data"]["total_kwh"]
        self.assertEqual(app.api("GET", "/api/app/summary")[1]["remaining_kwh"], kwh)
        self.assertIsNotNone(app.api("POST", f"/api/app/orders/{code}/pay", {"method": "test"})[1]["error"])
        self.assertEqual(app.api("GET", "/api/app/summary")[1]["remaining_kwh"], kwh)

        other, _ = app_user()
        self.assertEqual(other.api("GET", f"/api/orders/{code}")[0], 404)
        self.assertEqual(other.api("POST", f"/api/app/orders/{code}/pay", {"method": "test"})[0], 404)

    def test_polling_does_not_overwrite_cart(self):
        app, _ = app_user()
        pid = app.api("GET", "/api/packages")[1]["data"][0]["id"]
        for expected in range(1, 11):
            polls = [threading.Thread(target=app.api, args=("GET", "/api/app/summary")) for _ in range(4)]
            for p in polls:
                p.start()
            app.api("POST", "/api/app/cart", {"package_id": pid, "quantity": 1})
            for p in polls:
                p.join()
            self.assertEqual(app.api("GET", "/api/app/cart")[1]["count"], expected)

    def test_double_checkout_creates_one_order(self):
        app, _ = app_user()
        pid = app.api("GET", "/api/packages")[1]["data"][0]["id"]
        total = app.api("POST", "/api/app/cart", {"package_id": pid, "quantity": 1})[1]["total"]
        body = {"name": "A", "phone": "0901234567", "email": "a@b.vn", "total": total, "method": "test"}
        results = []
        clicks = [threading.Thread(target=lambda: results.append(app.api("POST", "/api/app/checkout", body)[0])) for _ in range(3)]
        for c in clicks:
            c.start()
        for c in clicks:
            c.join()
        self.assertEqual(sorted(results), [201, 409, 409])
        self.assertEqual(app.api("GET", "/api/orders")[1]["total"], 1)


class ChargingTest(unittest.TestCase):
    def test_no_quota_cannot_start(self):
        app, _ = app_user()
        code, no = free_port(app)
        self.assertFalse(app.api("GET", f"/api/app/connectors/{code}/{no}")[1]["data"]["can_start"])
        status, _ = app.api("POST", "/api/app/sessions", {"station_code": code, "connector": no, "idempotency_key": "k"})
        self.assertEqual(status, 422)

    def test_full_charge_is_shared_with_web(self):
        app, email = app_user()
        buy(app)
        before = app.api("GET", "/api/app/summary")[1]["remaining_kwh"]
        app.api("POST", "/api/app/vehicles", {"name": "VF 9", "battery_kwh": 123, "consumption_kwh_per_100km": 20})
        code, no = free_port(app)
        info = app.api("GET", f"/api/app/connectors/{code}/{no}")[1]
        self.assertTrue(info["data"]["can_start"], info)
        body = {"station_code": code, "connector": no, "idempotency_key": secrets.token_hex(8), "vehicle_id": info["vehicles"][0]["id"]}
        status, started = app.api("POST", "/api/app/sessions", body)
        self.assertEqual(status, 201, started)
        sid = started["data"]["id"]
        self.assertEqual(started["data"]["battery_kwh"], 123)
        self.assertEqual(app.api("POST", "/api/app/sessions", body)[1]["data"]["id"], sid)

        # Thiết bị thứ hai cùng tài khoản thấy phiên đang chạy.
        second = Browser(APP)
        second.api("GET", "/api/app/summary")
        second.api("POST", "/api/app/login", {"email": email, "password": PASSWORD})
        self.assertEqual(second.api("GET", "/api/app/summary")[1]["active_session"]["id"], sid)

        for _ in range(20):
            live = app.api("GET", f"/api/app/sessions/{sid}")[1]["data"]
            if live["status"] == "charging" and live["kwh"] > 0:
                break
            time.sleep(0.5)
        self.assertEqual(live["status"], "charging")

        other, _ = app_user()
        self.assertEqual(other.api("GET", f"/api/app/sessions/{sid}")[0], 404)
        self.assertEqual(other.api("POST", f"/api/app/sessions/{sid}/stop")[0], 404)

        done = app.api("POST", f"/api/app/sessions/{sid}/stop")[1]["data"]
        self.assertEqual((done["status"], done["sync"]), ("completed", "synced"))
        app.api("POST", f"/api/app/sessions/{sid}/stop")
        after = app.api("GET", "/api/app/summary")[1]
        self.assertIsNone(after["active_session"])
        self.assertAlmostEqual(after["remaining_kwh"], before - done["deducted_kwh"], places=2)

        history = app.api("GET", "/api/app/charging-history")[1]["data"]
        self.assertEqual([h["session_code"] for h in history], [done["code"]])
        self.assertEqual(other.api("GET", f"/api/app/charging-history/{history[0]['id']}")[0], 404)


class TripTest(unittest.TestCase):
    TRIP = {"start": "TP Hồ Chí Minh", "destination": "Đà Lạt", "vehicle": "vf8", "battery": 60}

    def test_guest_plans_but_cannot_save(self):
        app = Browser(APP)
        self.assertTrue(app.api("GET", "/api/app/trip-options")[1]["vehicles"])
        status, body = app.api("POST", "/api/app/trips/plan", self.TRIP)
        self.assertEqual(status, 200, body)
        self.assertTrue(body["trip"]["feasible"])
        self.assertFalse(body["can_save"])
        self.assertEqual(app.api("POST", "/api/app/trips")[0], 401)
        self.assertIn("start", app.api("POST", "/api/app/trips/plan", {**self.TRIP, "start": "Paris"})[1]["errors"])
        self.assertIn("destination", app.api("POST", "/api/app/trips/plan", {**self.TRIP, "destination": "ho chi minh"})[1]["errors"])

    def test_save_and_view(self):
        app, _ = app_user()
        self.assertEqual(app.api("POST", "/api/app/trips")[0], 409)
        plan = app.api("POST", "/api/app/trips/plan", self.TRIP)[1]
        status, saved = app.api("POST", "/api/app/trips", {
            "result_token": plan["result_token"]
        })
        self.assertEqual(status, 201)
        trip = app.api("GET", f"/api/app/trips/{saved['id']}")[1]
        self.assertEqual(len(trip["stops"]), len(plan["stops"]))
        self.assertEqual([p["code"] for p in trip["route"]], [p["code"] for p in plan["route"]])
        self.assertEqual(len(app.api("GET", "/api/app/trips")[1]["data"]), 1)
        other, _ = app_user()
        self.assertEqual(other.api("GET", f"/api/app/trips/{saved['id']}")[0], 404)


if __name__ == "__main__":
    unittest.main()
