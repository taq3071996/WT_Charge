# MoPhong: trụ sạc giả lập và Core

Môi trường mô phỏng trụ sạc cho phần **Vấn đề 1: Core liên kết với trụ sạc** (Mai Hải Sơn). Chỉ cần Python 3.10 trở lên, không phải cài thêm thư viện.

```
python server.py            # http://127.0.0.1:8100  (trang điều khiển trụ)
python server.py --reset    # đặt lại dữ liệu demo
python -m unittest discover -s tests -v
```

## Mô hình

```
App ──quét QR WTC:STN_001:1──▶ Core ──RemoteStartTransaction──▶ Trụ (giả lập)
Trụ ──StatusNotification / StartTransaction / MeterValues / StopTransaction──▶ Core
Core ──trừ kWh──▶ standalone: data/state.json  |  laravel: API nội bộ của web (PR #12)
```

- **100 trạm** đọc từ `../web/database/data/stations.csv`, mỗi cổng có một mã QR `WTC:{mã trạm}:{số cổng}`.
- **Trạng thái cổng:** Available → Preparing → Charging → Finishing → Available. Ngoài ra còn Faulted và Unavailable.
- **Trạng thái phiên:** pending → charging → completed, hoặc pending → failed.
- **Cách tính kWh:** công suất × thời gian × `speedup` (mặc định ×60). Pin xe trên 80% thì công suất giảm. Phiên tự dừng khi chạm hết kWh của gói hoặc khi xe đầy pin.
- **Quy tắc an toàn:** bấm bắt đầu hai lần vẫn chỉ tạo một phiên, nhờ `idempotency_key`. Dừng hai lần không trừ thêm. Mỗi khách chỉ có một phiên đang chạy, mỗi cổng cũng vậy. Tính bằng Wh nguyên nên số kWh không bao giờ âm. Không cắm súng trong 60 giây thì phiên thất bại và không trừ kWh. Nếu web không nhận được kết quả, Core giữ lại và gửi lại sau mỗi 10 giây.

## Trang điều khiển trụ (http://127.0.0.1:8100)

Bấm vào một cổng để làm các việc sau:
- tải **ảnh QR (PNG)** của cổng đó, rồi dùng ảnh này trong App;
- giả lập phía trụ: **cắm súng, rút súng, báo lỗi, khôi phục, cho khách khác chiếm cổng**;
- xem phiên đang chạy và **nhật ký Core ⇄ Trụ ⇄ Web**;
- cộng thêm 40 kWh demo cho một tài khoản (chỉ có ở chế độ standalone).

Trang này chỉ mở được trên chính máy chạy Core.

## Dùng chung dữ liệu với web (chế độ `laravel`)

Cách nhanh nhất là chạy bằng Docker cùng web và App, không phải cài Python hay chép khóa: xem `docs/setup/app.md`. Các bước dưới đây dành cho khi muốn chạy Core trực tiếp bằng Python.

1. Merge các PR #9 → #12 của Mai, rồi chạy web: `php artisan migrate:fresh --seed` và `php artisan serve`.
2. Đặt cùng một cặp khóa ở cả hai phía:
   - `web/.env`: `INTERNAL_QUOTA_KEY=...` và `INTERNAL_SESSIONS_KEY=...`
   - `MoPhong/config.json` (chép từ `config.example.json`): `"mode": "laravel"`, `"internal_quota_key"`, `"internal_sessions_key"`, `"web_url"`
3. Chạy `python server.py --mode laravel`. Lúc này Core hỏi số kWh còn lại qua `GET /api/internal/users/{id}/quota` và báo phiên sạc qua `POST /api/internal/charging-sessions`, nên phiên sạc trên App được trừ thẳng vào CSDL web.

**Tài khoản:** ở chế độ này Core không có tài khoản riêng và không cho đăng nhập trực tiếp. Khách đăng nhập trên App bằng tài khoản web. Laravel (`web/app/Services/Charging/CoreClient.php`) gửi kèm thông tin khách và một khóa suy ra từ `internal_sessions_key`, nên không phải cấu hình thêm. 5 tài khoản demo trong Core chỉ dùng ở chế độ `standalone`.

## Cấu trúc

| File | Nội dung |
|---|---|
| `wtcore/simulator.py` | Trụ giả lập, trạng thái cổng/phiên, công tơ, tự dừng, đồng bộ trừ kWh |
| `wtcore/quota.py` | `LocalQuota` (file JSON) và `LaravelQuota` (API nội bộ của web) |
| `wtcore/http_api.py` | API cho App (`/api/...`) và cho trang điều khiển (`/api/sim/...`) |
| `wtcore/store.py` | Lưu trạng thái ra `data/state.json`, tài khoản demo |
| `dashboard/` | Trang điều khiển trụ (HTML/CSS/JS, tạo QR bằng `qrcode-generator`, giấy phép MIT) |
| `tests/test_core.py` | 14 test: luồng sạc, bấm hai lần, hết kWh, hết hạn gói, rút súng, lỗi trụ, gửi lại khi web lỗi, khởi động lại |
