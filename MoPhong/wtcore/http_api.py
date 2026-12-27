"""HTTP API của Core (chỉ dùng thư viện chuẩn của Python).

/api/...      dành cho App. Hai cách nhận ra người dùng:
              - standalone: token Bearer, tài khoản demo của Core
              - laravel: máy chủ App (App/server) đã kiểm tra đăng nhập bằng tài khoản web,
                rồi gửi kèm X-App-Key và X-App-User. Core không có tài khoản riêng.
/api/sim/...  dành cho trang điều khiển trụ, chỉ nhận lời gọi từ chính máy này
/             trang điều khiển trụ (dashboard/)
"""

from __future__ import annotations

import base64
import hashlib
import hmac
import json
import mimetypes
import re
import traceback
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs, urlparse

from .config import BASE_DIR
from .quota import QuotaError
from .simulator import ChargingError, Simulator, parse_qr
from .store import check_password

DASHBOARD_DIR = BASE_DIR / "dashboard"
MAX_BODY = 64 * 1024


class ApiError(Exception):
    def __init__(self, status: int, message: str, extra: dict | None = None):
        super().__init__(message)
        self.status = status
        self.extra = extra or {}


def app_key(sessions_key: str) -> str:
    """Khóa máy chủ App dùng để gọi Core, suy ra từ khóa hai bên đã có sẵn nên không phải cấu hình thêm."""
    return hmac.new(sessions_key.encode(), b"wt-charge-app-gateway", hashlib.sha256).hexdigest()


def make_handler(sim: Simulator):
    routes: list[tuple[str, re.Pattern, str]] = []

    def route(method: str, pattern: str):
        def deco(fn):
            routes.append((method, re.compile("^" + pattern + "$"), fn.__name__))
            return fn
        return deco

    class Handler(BaseHTTPRequestHandler):
        server_version = "WTChargeCore/1.0"

        # ---------------------------------------------------------- khung chung

        def log_message(self, fmt, *args):  # bớt log ồn ào
            if "/api/sim/state" in (self.path or "") or "/api/sessions/" in (self.path or ""):
                return
            super().log_message(fmt, *args)

        def do_OPTIONS(self):
            self.send_response(204)
            self._cors()
            self.end_headers()

        def do_GET(self):
            self._dispatch("GET")

        def do_POST(self):
            self._dispatch("POST")

        def _cors(self):
            self.send_header("Access-Control-Allow-Origin", "*")
            self.send_header("Access-Control-Allow-Headers", "Authorization, Content-Type")
            self.send_header("Access-Control-Allow-Methods", "GET, POST, OPTIONS")

        def _send(self, status: int, payload) -> None:
            body = json.dumps(payload, ensure_ascii=False).encode()
            self.send_response(status)
            self.send_header("Content-Type", "application/json; charset=utf-8")
            self.send_header("Cache-Control", "no-store")
            self.send_header("Content-Length", str(len(body)))
            if not self.path.startswith("/api/sim/"):
                self._cors()
            self.end_headers()
            self.wfile.write(body)

        def _dispatch(self, method: str) -> None:
            url = urlparse(self.path)
            self.query = parse_qs(url.query)
            path = url.path
            if not path.startswith("/api/"):
                return self._static(path) if method == "GET" else self._send(405, {"message": "Method not allowed"})
            for m, pattern, name in routes:
                match = pattern.match(path)
                if m == method and match:
                    try:
                        if path.startswith("/api/sim/") and not sim.cfg.sim_from_docker and self.client_address[0] not in ("127.0.0.1", "::1"):
                            raise ApiError(403, "Trang điều khiển trụ chỉ dùng trên máy chạy Core.")
                        status, payload = getattr(self, name)(*match.groups())
                        return self._send(status, payload)
                    except ApiError as e:
                        return self._send(e.status, {"message": str(e), **e.extra})
                    except ChargingError as e:
                        return self._send(e.status, {"message": str(e), **e.extra})
                    except QuotaError as e:
                        return self._send(503, {"message": str(e)})
                    except Exception as e:
                        traceback.print_exc()
                        return self._send(500, {"message": f"Lỗi Core: {e}"})
            self._send(404, {"message": "Không có API này."})

        def _json(self) -> dict:
            length = int(self.headers.get("Content-Length") or 0)
            if length > MAX_BODY:
                raise ApiError(413, "Dữ liệu gửi lên quá lớn.")
            raw = self.rfile.read(length) if length else b""
            try:
                data = json.loads(raw.decode() or "{}")
            except ValueError:
                raise ApiError(400, "Dữ liệu không phải JSON.")
            if not isinstance(data, dict):
                raise ApiError(400, "Dữ liệu phải là một object JSON.")
            return data

        def _from_app_server(self) -> bool:
            key = sim.cfg.internal_sessions_key
            given = self.headers.get("X-App-Key", "")
            return bool(key) and hmac.compare_digest(given.encode(), app_key(key).encode())

        def _user(self) -> dict:
            if sim.quota.name == "laravel":
                if not self._from_app_server():
                    raise ApiError(401, "Core chỉ nhận lời gọi từ máy chủ App.")
                try:
                    data = json.loads(base64.b64decode(self.headers.get("X-App-User", ""), validate=True))
                    user = {"id": int(data["id"]), "email": str(data["email"]), "name": str(data["name"]),
                            "role": str(data["role"]), "battery_kwh": float(data["battery_kwh"])}
                except (ValueError, KeyError, TypeError):
                    raise ApiError(401, "Bạn cần đăng nhập lại.")
                sim.store.remember_account(user)
                return user
            auth = self.headers.get("Authorization", "")
            token = auth[7:] if auth.startswith("Bearer ") else ""
            user = sim.store.user_for_token(token) if token else None
            if user is None:
                raise ApiError(401, "Bạn cần đăng nhập lại.")
            return user

        def _static(self, path: str) -> None:
            rel = "index.html" if path in ("", "/") else path.lstrip("/")
            target = (DASHBOARD_DIR / rel).resolve()
            if DASHBOARD_DIR.resolve() not in target.parents or not target.is_file():
                return self._send(404, {"message": "Không tìm thấy."})
            data = target.read_bytes()
            ctype = mimetypes.guess_type(target.name)[0] or "application/octet-stream"
            if ctype.startswith("text/") or ctype.endswith("javascript"):
                ctype += "; charset=utf-8"
            self.send_response(200)
            self.send_header("Content-Type", ctype)
            self.send_header("Content-Length", str(len(data)))
            self.send_header("Cache-Control", "no-cache")
            self.end_headers()
            self.wfile.write(data)

        # ---------------------------------------------------------- API cho App

        @route("GET", "/api/config")
        def config(self):
            return 200, {
                "mode": sim.quota.name,
                "speedup": sim.cfg.speedup,
                "kwh_value_vnd": sim.cfg.kwh_value_vnd,
                "web_url": sim.cfg.web_url,
                "start_timeout_seconds": sim.cfg.start_timeout_seconds,
            }

        @route("POST", "/api/auth/login")
        def login(self):
            if sim.quota.name == "laravel":
                raise ApiError(403, "Hãy đăng nhập trên App bằng tài khoản web.")
            data = self._json()
            account = sim.store.account_by_email(str(data.get("email", "")))
            if account is None or not check_password(str(data.get("password", "")), account["password"]):
                raise ApiError(422, "Email hoặc mật khẩu không đúng.")
            token = sim.store.issue_token(account["id"])
            sim.event("•", f"App: {account['email']} đăng nhập")
            return 200, {"token": token, "user": public_user(account)}

        @route("POST", "/api/auth/logout")
        def logout(self):
            auth = self.headers.get("Authorization", "")
            if auth.startswith("Bearer "):
                sim.store.revoke_token(auth[7:])
            return 200, {"ok": True}

        @route("GET", "/api/me")
        def me(self):
            user = self._user()
            with sim.lock:
                active = sim.active_session_for(user["id"])
                active_view = sim.session_view(active) if active else None
            try:
                remaining = sim.remaining_wh(user["id"]) / 1000
                error = None
            except QuotaError as e:
                remaining, error = None, str(e)
            return 200, {
                "user": public_user(user),
                "remaining_kwh": remaining,
                "remaining_error": error,
                "active_session": active_view,
                "mode": sim.quota.name,
                "kwh_value_vnd": sim.cfg.kwh_value_vnd,
                "web_url": sim.cfg.web_url,
            }

        @route("GET", "/api/stations")
        def stations(self):
            if not self._from_app_server():  # App cho khách chưa đăng nhập xem trạm
                self._user()
            q = (self.query.get("q", [""])[0]).strip().lower()
            rows = []
            with sim.lock:
                for st in sim.stations.values():
                    if q and q not in (st["code"] + " " + st["name"] + " " + st["province"]).lower():
                        continue
                    free = sum(1 for n in range(1, st["total_ports"] + 1)
                               if sim.connectors[(st["code"], n)]["status"] in ("Available", "Preparing")
                               and not sim.connectors[(st["code"], n)]["external"])
                    rows.append({**sim.station_view(st), "free_ports": free})
            return 200, {"data": rows}

        @route("GET", r"/api/stations/([A-Za-z0-9_\-]{1,30})")
        def station(self, code):
            if not self._from_app_server():
                self._user()
            with sim.lock:
                st = sim.stations.get(code)
                if st is None:
                    raise ApiError(404, f"Không tìm thấy trạm {code}.")
                ports = [sim.connector_view(sim.connectors[(code, n)]) for n in range(1, st["total_ports"] + 1)]
                for port in ports:
                    port.pop("session_id")  # mã phiên của khách khác
                return 200, {"data": {**sim.station_view(st), "connectors": ports}}

        @route("POST", "/api/qr/resolve")
        def resolve_qr(self):
            user = self._user()
            text = str(self._json().get("text", ""))
            parsed = parse_qr(text)
            if not parsed:
                raise ApiError(422, "Mã QR không phải của trụ WT Charge (cần dạng WTC:MÃ_TRẠM:SỐ_CỔNG).")
            return 200, {"data": sim.connector_info(user, *parsed)}

        @route("GET", r"/api/connectors/([A-Za-z0-9_\-]{1,30})/(\d{1,2})")
        def connector(self, station_code, no):
            user = self._user()
            return 200, {"data": sim.connector_info(user, station_code, int(no))}

        @route("POST", "/api/sessions")
        def start(self):
            user = self._user()
            data = self._json()
            try:
                no = int(data.get("connector"))
            except (TypeError, ValueError):
                raise ApiError(422, "Thiếu số cổng.")
            s = sim.start_session(user, str(data.get("station_code", "")), no, str(data.get("idempotency_key", "")))
            with sim.lock:
                return 201, {"data": sim.session_view(s)}

        @route("GET", r"/api/sessions/(\d+)")
        def show(self, sid):
            user = self._user()
            with sim.lock:
                s = sim.session(int(sid))
                if s is None or s["user_id"] != user["id"]:
                    raise ApiError(404, "Không tìm thấy phiên sạc.")
                return 200, {"data": sim.session_view(s)}

        @route("POST", r"/api/sessions/(\d+)/stop")
        def stop(self, sid):
            user = self._user()
            s = sim.stop_session(user, int(sid), "user")
            with sim.lock:
                return 200, {"data": sim.session_view(s)}

        @route("GET", "/api/my/active-session")
        def my_active_session(self):
            user = self._user()
            with sim.lock:
                s = sim.active_session_for(user["id"])
                return 200, {"data": sim.session_view(s) if s else None}

        @route("GET", "/api/my/sessions")
        def my_sessions(self):
            user = self._user()
            return 200, {"data": sim.user_sessions(user["id"])}

        # ---------------------------------------------------------- API trang điều khiển trụ

        @route("GET", "/api/sim/state")
        def sim_state(self):
            return 200, sim.dashboard_state()

        @route("POST", r"/api/sim/connectors/([A-Za-z0-9_\-]{1,30})/(\d{1,2})/(plug|unplug|fault|recover|occupy|free)")
        def sim_connector(self, station_code, no, action):
            return 200, {"data": sim.sim_action(station_code, int(no), action)}

        @route("POST", r"/api/sim/sessions/(\d+)/stop")
        def sim_stop(self, sid):
            s = sim.stop_session(None, int(sid), "user")
            with sim.lock:
                return 200, {"data": sim.session_view(s)}

        @route("POST", r"/api/sim/users/(\d+)/topup")
        def sim_topup(self, user_id):
            kwh = float(self._json().get("kwh", 40))
            if not 0 < kwh <= 1000:
                raise ApiError(422, "Số kWh phải trong khoảng 0–1000.")
            sim.quota.topup(int(user_id), kwh)
            sim._remaining_cache.pop(int(user_id), None)
            sim.event("•", f"Cộng {kwh:g} kWh demo cho tài khoản #{user_id}")
            return 200, {"ok": True}

        @route("POST", "/api/sim/reset")
        def sim_reset(self):
            sim.reset_data()
            return 200, {"ok": True}

    return Handler


def public_user(account: dict) -> dict:
    return {k: account[k] for k in ("id", "email", "name", "role", "battery_kwh")}


def make_server(sim: Simulator, host: str, port: int) -> ThreadingHTTPServer:
    server = ThreadingHTTPServer((host, port), make_handler(sim))
    server.daemon_threads = True
    return server
