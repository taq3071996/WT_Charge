"""Chạy webapp WT Charge (giao diện app điện thoại).

    python serve.py          # http://127.0.0.1:8200, chỉ mở trên máy này
    python serve.py --lan    # mở cho điện thoại cùng mạng Wi-Fi vào thử

Trang tĩnh nằm trong public/. Mọi lời gọi /api/... được chuyển tiếp sang Core (MoPhong),
nên App và trang điều khiển trụ luôn thấy cùng một dữ liệu.
"""

from __future__ import annotations

import argparse
import http.client
import json
import mimetypes
import os
import socket
import sys
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import urlparse

PUBLIC = Path(__file__).resolve().parent / "public"
CORE_URL = os.environ.get("WTC_CORE_URL", "http://127.0.0.1:8100")

# Chỉ chuyển tiếp API dành cho App. /api/sim/... (điều khiển trụ) KHÔNG đi qua đây.
ALLOWED = ("/api/config", "/api/auth/", "/api/me", "/api/stations", "/api/qr/",
           "/api/connectors/", "/api/sessions", "/api/my/")
MAX_BODY = 64 * 1024

mimetypes.add_type("application/manifest+json", ".webmanifest")
mimetypes.add_type("text/javascript", ".js")


class Handler(BaseHTTPRequestHandler):
    server_version = "WTChargeApp/1.0"

    def log_message(self, fmt, *args):
        if "/api/sessions/" in self.path or "/api/me" in self.path:
            return
        super().log_message(fmt, *args)

    def do_GET(self):
        self._route("GET")

    def do_POST(self):
        self._route("POST")

    def _route(self, method: str) -> None:
        path = urlparse(self.path).path
        if path.startswith("/api/"):
            if not any(path == p.rstrip("/") or path.startswith(p) for p in ALLOWED):
                return self._json(404, {"message": "Không có API này."})
            return self._proxy(method)
        if method != "GET":
            return self._json(405, {"message": "Method not allowed"})
        self._static(path)

    def _json(self, status: int, payload: dict) -> None:
        body = json.dumps(payload, ensure_ascii=False).encode()
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def _proxy(self, method: str) -> None:
        length = int(self.headers.get("Content-Length") or 0)
        if length > MAX_BODY:
            return self._json(413, {"message": "Dữ liệu gửi lên quá lớn."})
        body = self.rfile.read(length) if length else None
        core = urlparse(CORE_URL)
        headers = {"Content-Type": self.headers.get("Content-Type", "application/json")}
        if self.headers.get("Authorization"):
            headers["Authorization"] = self.headers["Authorization"]
        try:
            conn = http.client.HTTPConnection(core.hostname, core.port or 80, timeout=15)
            conn.request(method, self.path, body=body, headers=headers)
            resp = conn.getresponse()
            data = resp.read()
            conn.close()
        except OSError:
            return self._json(502, {"message": f"App không kết nối được Core ({CORE_URL}). Hãy chạy MoPhong/server.py."})
        self.send_response(resp.status)
        self.send_header("Content-Type", resp.getheader("Content-Type", "application/json"))
        self.send_header("Cache-Control", "no-store")
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()
        self.wfile.write(data)

    def _static(self, path: str) -> None:
        rel = path.lstrip("/") or "index.html"
        target = (PUBLIC / rel).resolve()
        if PUBLIC not in target.parents or not target.is_file():
            target = PUBLIC / "index.html"  # ứng dụng một trang: đường dẫn lạ vẫn mở app
        data = target.read_bytes()
        ctype = mimetypes.guess_type(target.name)[0] or "application/octet-stream"
        if ctype.startswith("text/") or ctype.endswith(("javascript", "json")):
            ctype += "; charset=utf-8"
        self.send_response(200)
        self.send_header("Content-Type", ctype)
        self.send_header("Content-Length", str(len(data)))
        self.send_header("Cache-Control", "no-cache")
        self.end_headers()
        self.wfile.write(data)


def lan_ip() -> str:
    try:
        with socket.socket(socket.AF_INET, socket.SOCK_DGRAM) as s:
            s.connect(("10.255.255.255", 1))
            return s.getsockname()[0]
    except OSError:
        return "127.0.0.1"


def main() -> None:
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8")
    parser = argparse.ArgumentParser(description="WT Charge App")
    parser.add_argument("--port", type=int, default=int(os.environ.get("WTC_APP_PORT", 8200)))
    parser.add_argument("--lan", action="store_true", help="cho điện thoại cùng Wi-Fi truy cập")
    args = parser.parse_args()

    host = "0.0.0.0" if args.lan else "127.0.0.1"
    server = ThreadingHTTPServer((host, args.port), Handler)
    server.daemon_threads = True
    print(f"WT Charge App | Core: {CORE_URL}")
    print(f"  Mở trên máy tính: http://127.0.0.1:{args.port}/")
    if args.lan:
        print(f"  Mở trên điện thoại (cùng Wi-Fi): http://{lan_ip()}:{args.port}/")
    print("  Ctrl+C để dừng.")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass
    finally:
        server.server_close()


if __name__ == "__main__":
    main()
