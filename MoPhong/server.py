"""Chạy Core mô phỏng trụ sạc.

    python server.py                 # chế độ standalone, http://127.0.0.1:8100
    python server.py --mode laravel  # dùng chung dữ liệu kWh với web (cần web và khóa nội bộ)
    python server.py --reset         # xóa phiên sạc, đưa kWh demo về ban đầu
"""

from __future__ import annotations

import argparse
import sys
import threading

from wtcore.config import load_config
from wtcore.http_api import make_server
from wtcore.quota import LaravelQuota, LocalQuota
from wtcore.simulator import Simulator
from wtcore.store import DEMO_PASSWORD, Store


def build(cfg):
    store = Store(cfg.state_path)
    if cfg.mode == "laravel":
        if not (cfg.internal_quota_key and cfg.internal_sessions_key):
            sys.exit("Chế độ laravel cần internal_quota_key và internal_sessions_key (trùng với web/.env).")
        quota = LaravelQuota(cfg.web_url, cfg.internal_quota_key, cfg.internal_sessions_key)
    else:
        quota = LocalQuota(store)
    return Simulator(cfg, store, quota)


def main() -> None:
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8")
    parser = argparse.ArgumentParser(description="WT Charge - Core mô phỏng trụ sạc")
    parser.add_argument("--mode", choices=["standalone", "laravel"])
    parser.add_argument("--port", type=int)
    parser.add_argument("--reset", action="store_true", help="đặt lại dữ liệu mô phỏng trước khi chạy")
    args = parser.parse_args()

    cfg = load_config()
    if args.mode:
        cfg.mode = args.mode
    if args.port:
        cfg.port = args.port

    sim = build(cfg)
    if args.reset:
        sim.reset_data()

    worker = threading.Thread(target=sim.run_forever, name="charger-loop", daemon=True)
    worker.start()
    server = make_server(sim, cfg.host, cfg.port)

    ports = sum(s["total_ports"] for s in sim.stations.values())
    print(f"WT Charge Core mô phỏng | chế độ: {cfg.mode} | {len(sim.stations)} trạm, {ports} cổng | speedup x{cfg.speedup:g}")
    print(f"  Trang điều khiển trụ: http://{cfg.host}:{cfg.port}/")
    print(f"  API cho App:          http://{cfg.host}:{cfg.port}/api/")
    if cfg.mode == "standalone":
        print(f"  Tài khoản demo: an@wtcharge.test / {DEMO_PASSWORD} (cũng có binh, chi, dung)")
    else:
        print("  Tài khoản: dùng chung với web, đăng nhập trên App")
    print("  Ctrl+C để dừng.")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass
    finally:
        sim.stop()
        worker.join(timeout=3)
        server.server_close()
        print("Đã dừng Core, dữ liệu đã lưu.")


if __name__ == "__main__":
    main()
