"""Cấu hình của Core mô phỏng.

Thứ tự ưu tiên: biến môi trường > config.json > giá trị mặc định bên dưới.
"""

from __future__ import annotations

import json
import os
from dataclasses import dataclass, field, fields
from pathlib import Path

BASE_DIR = Path(__file__).resolve().parent.parent  # thư mục MoPhong/


@dataclass
class Config:
    host: str = "127.0.0.1"
    port: int = 8100

    # standalone: tự giữ dữ liệu kWh trong data/state.json (chạy được khi web chưa chạy)
    # laravel: hỏi kWh còn lại và báo phiên sạc qua API nội bộ của web (dùng chung CSDL)
    mode: str = "standalone"
    web_url: str = "http://127.0.0.1:8000"
    internal_quota_key: str = ""
    internal_sessions_key: str = ""

    # kWh đã sạc = công suất (kW) × số giờ × speedup. Tài liệu nhóm: mặc định 60.
    speedup: float = 60.0
    # Số giây (thật) từ lúc bấm "Bắt đầu" đến khi trụ báo đã cắm súng, nếu bật tự cắm.
    auto_plug_seconds: float = 2.0
    auto_plug: bool = True
    # Quá số giây này mà trụ chưa nhận súng thì phiên thất bại, không trừ kWh.
    start_timeout_seconds: float = 60.0
    # Giá trị quy đổi 1 kWh ra tiền để hiển thị (gói Phổ thông 380.000 đ / 100 kWh).
    kwh_value_vnd: int = 3800

    # Trang điều khiển trụ chỉ nhận lời gọi từ chính máy chạy Core. Trong Docker, trình duyệt trên máy
    # đi vào qua cổng của Docker nên có địa chỉ khác; compose bật cờ này và chỉ mở cổng ở 127.0.0.1.
    sim_from_docker: bool = False

    stations_csv: str = "../web/database/data/stations.csv"
    state_file: str = "data/state.json"
    tick_seconds: float = 0.5

    extra: dict = field(default_factory=dict)

    @property
    def stations_path(self) -> Path:
        return (BASE_DIR / self.stations_csv).resolve()

    @property
    def state_path(self) -> Path:
        return (BASE_DIR / self.state_file).resolve()


def load_config(path: Path | None = None) -> Config:
    cfg = Config()
    path = path or BASE_DIR / "config.json"
    if path.exists():
        data = json.loads(path.read_text(encoding="utf-8"))
        for f in fields(cfg):
            if f.name in data:
                setattr(cfg, f.name, data[f.name])

    # Biến môi trường dạng WTC_PORT, WTC_MODE, WTC_WEB_URL, ...
    for f in fields(cfg):
        env = os.environ.get("WTC_" + f.name.upper())
        if env is None or f.name == "extra":
            continue
        current = getattr(cfg, f.name)
        if isinstance(current, bool):
            setattr(cfg, f.name, env.lower() in ("1", "true", "yes", "on"))
        elif isinstance(current, int):
            setattr(cfg, f.name, int(env))
        elif isinstance(current, float):
            setattr(cfg, f.name, float(env))
        else:
            setattr(cfg, f.name, env)

    if cfg.mode not in ("standalone", "laravel"):
        raise ValueError("mode phải là 'standalone' hoặc 'laravel'")
    return cfg
