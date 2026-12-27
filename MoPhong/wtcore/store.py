"""Lưu trạng thái Core ra file JSON. Mọi thay đổi phải giữ `store.lock`."""

from __future__ import annotations

import hashlib
import json
import os
import secrets
import threading
import time
from pathlib import Path

DEMO_PASSWORD = "demo12345"

# Trùng với DemoSeeder của web (PR #14): cùng email, cùng thứ tự id sau `migrate:fresh --seed`.
DEMO_ACCOUNTS = [
    # key, tên, vai trò, web_user_id, pin xe (kWh)
    ("admin", "Quản trị viên", "admin", 1, 60),
    ("an", "Nguyễn Văn An", "customer", 2, 42),
    ("binh", "Trần Thị Bình", "customer", 3, 75),
    ("chi", "Lê Kim Chi", "customer", 4, 60),
    ("dung", "Phạm Tiến Dũng", "customer", 5, 60),
]

# Số kWh còn lại giống kết quả DemoSeeder (an 82,5 / bình 217,4 / chi 0 / dũng 0).
DEMO_PACKAGES = [
    # web_user_id, tên gói, kWh của gói, kWh còn lại, còn hạn (ngày)
    (2, "Phổ thông", 100, 82.5, 54),
    (3, "Đường dài", 250, 217.4, 78),
]


def hash_password(password: str, salt: str | None = None) -> str:
    salt = salt or secrets.token_hex(8)
    digest = hashlib.pbkdf2_hmac("sha256", password.encode(), salt.encode(), 100_000).hex()
    return f"pbkdf2${salt}${digest}"


def check_password(password: str, stored: str) -> bool:
    try:
        _, salt, _ = stored.split("$")
    except ValueError:
        return False
    return secrets.compare_digest(hash_password(password, salt), stored)


def fresh_state() -> dict:
    now = time.time()
    accounts = []
    for key, name, role, user_id, battery in DEMO_ACCOUNTS:
        accounts.append({
            "id": user_id,
            "email": f"{key}@wtcharge.test",
            "name": name,
            "role": role,
            "battery_kwh": battery,
            "password": hash_password(DEMO_PASSWORD),
        })

    packages = []
    for i, (user_id, name, total, left, days) in enumerate(DEMO_PACKAGES, start=1):
        packages.append({
            "id": i,
            "user_id": user_id,
            "name": name,
            "total_wh": int(total * 1000),
            "remaining_wh": int(round(left * 1000)),
            "expires_at": now + days * 86400,
        })

    return {
        "version": 1,
        "accounts": accounts,
        "packages": packages,  # chỉ dùng ở chế độ standalone
        "sessions": [],
        "tokens": {},
        "next_session_id": 1,
        "next_package_id": len(packages) + 1,
    }


class Store:
    def __init__(self, path: Path):
        self.path = path
        self.lock = threading.RLock()
        self.dirty = False
        if path.exists():
            self.data = json.loads(path.read_text(encoding="utf-8"))
        else:
            self.data = fresh_state()
            self.dirty = True

    def reset(self) -> None:
        with self.lock:
            self.data = fresh_state()
            self.dirty = True
            self.save()

    def mark(self) -> None:
        self.dirty = True

    def save(self, force: bool = False) -> None:
        with self.lock:
            if not (self.dirty or force):
                return
            self.path.parent.mkdir(parents=True, exist_ok=True)
            tmp = self.path.with_suffix(".tmp")
            tmp.write_text(json.dumps(self.data, ensure_ascii=False, indent=1), encoding="utf-8")
            os.replace(tmp, self.path)
            self.dirty = False

    # --- tài khoản và phiên đăng nhập của app ---

    def account_by_email(self, email: str) -> dict | None:
        email = email.strip().lower()
        return next((a for a in self.data["accounts"] if a["email"] == email), None)

    def account(self, user_id: int) -> dict | None:
        return next((a for a in self.data["accounts"] if a["id"] == user_id), None)

    def remember_account(self, user: dict) -> None:
        """Chế độ laravel: ghi lại người dùng web để trang điều khiển trụ hiện đúng email. Không có mật khẩu."""
        with self.lock:
            known = self.account(user["id"])
            if known is None:
                self.data["accounts"].append({**user, "password": ""})
                self.mark()
            elif any(known.get(k) != v for k, v in user.items()):
                known.update(user)
                self.mark()

    def issue_token(self, user_id: int) -> str:
        with self.lock:
            token = secrets.token_urlsafe(32)
            self.data["tokens"][token] = {"user_id": user_id, "expires": time.time() + 7 * 86400}
            self.mark()
            return token

    def user_for_token(self, token: str) -> dict | None:
        with self.lock:
            entry = self.data["tokens"].get(token)
            if not entry or entry["expires"] < time.time():
                return None
            return self.account(entry["user_id"])

    def revoke_token(self, token: str) -> None:
        with self.lock:
            if self.data["tokens"].pop(token, None):
                self.mark()
