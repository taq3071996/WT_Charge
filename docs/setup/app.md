# App WT Charge (PWA)

App cho khách hàng, chạy trên nền web và cài được lên màn hình chính Android và iPhone, không cần lên store. App dùng **chung tài khoản và database với web**: đăng ký ở đâu cũng đăng nhập được cả hai nơi, mua gói trên web thì app thấy kWh ngay, sạc trên app thì web thấy số kWh đã trừ.

App là một phần của Laravel trong `web/`, mở ở đường dẫn `/app/`.

## Chạy

Mở **Docker Desktop**, rồi chạy ở thư mục gốc:

```bash
docker compose up -d --build --wait
```

| Phần | Địa chỉ |
|---|---|
| Web | http://localhost:8000 |
| App | http://localhost:8000/app/ |
| Trang điều khiển trụ (Core) | http://localhost:8100 |

Tài khoản demo: `an`, `binh`, `chi`, `dung` + `@wtcharge.test`, mật khẩu `demo12345`. Core tự đọc khóa bí mật của web, không phải chép tay.

- Cổng bị chiếm: đặt `WEB_PORT` hoặc `CORE_PORT`, ví dụ `WEB_PORT=8001 docker compose up -d --build --wait`. PowerShell: `$env:WEB_PORT=8001`, rồi chạy lệnh.
- Sửa code trong `web/`, kể cả giao diện app: chạy lại lệnh trên. Sửa `MoPhong/`: `docker compose restart core`.
- Core tắt thì web và app vẫn chạy, chỉ phần sạc báo tạm ngắt.

## Mở trên điện thoại

Camera và việc cài app chỉ hoạt động qua HTTPS. Cách nhanh nhất là dùng Cloudflare Tunnel:

```bash
cloudflared tunnel --url http://localhost:8000
```

Trên điện thoại, mở `https://….trycloudflare.com/app/` (địa chỉ vừa hiện ra, thêm `/app/`), rồi vào **Tài khoản → Cài app** để xem hướng dẫn. Địa chỉ này đổi sau mỗi lần chạy, nên icon đã cài chỉ dùng được đến khi tắt tunnel. Muốn cài lâu dài thì cần tên miền cố định.

Khi tunnel đang bật, ai có địa chỉ cũng vào được cả web lẫn app, kể cả bằng tài khoản demo. Xong việc thì tắt đi.

## Tính năng

| Nhóm | Gồm có |
|---|---|
| Sạc | Quét QR bằng camera, chọn ảnh hoặc nhập mã; chọn xe; theo dõi phiên; biên nhận; lịch sử |
| Gói sạc | Tìm và lọc, giỏ hàng, đặt hàng, thanh toán thử nghiệm và VNPay, gói của tôi, lịch sử mua |
| Trạm | Danh sách và bản đồ, lọc, trạm gần tôi, tình trạng từng cổng, chỉ đường |
| Lịch trình | Tính điểm dừng sạc, bản đồ, gói gợi ý, lưu chuyến đi |
| Tài khoản | Đăng ký, đăng nhập, xe của tôi, cài app |

Lấy mã QR để thử: mở http://localhost:8100, bấm vào một ô cổng rồi chọn **Tải ảnh QR (PNG)**.

**Giới hạn:** giỏ hàng lưu theo từng thiết bị, chưa chung giữa máy tính và điện thoại. Quản trị viên dùng web.

## Cách hoạt động

```
Web (/) ────┐
            ├── Laravel (cổng 8000) ── database chung
App (/app/) ┘        │ ▲
                     ▼ │
              Core (cổng 8100) ── trụ mô phỏng
```

| File trong `web/` | Nội dung |
|---|---|
| `public/app/` | Giao diện app: HTML, CSS, JavaScript thuần, không cần build |
| `public/app/js/main.js` | Bảng màn hình, điều hướng, đồng bộ mỗi 5 giây |
| `public/app/sw.js` | Lưu giao diện để mở được khi mất mạng. Thêm file giao diện mới thì thêm vào `SHELL` và tăng số ở `CACHE` |
| `routes/app.php`, `app/Http/Controllers/App/` | API `/api/app/…`, dùng lại model và service của web |
| `app/Services/Charging/CoreClient.php` | Gọi Core thay cho khách đã đăng nhập |

## Kiểm thử

- `docker compose exec web php artisan test`: gồm test API của app (`tests/Feature/App`), không cần Core.
- `web/tests/EndToEnd/test_app.py`: thử toàn luồng với web và Core thật. Test tạo tài khoản, đơn hàng và phiên sạc mới, nên chỉ chạy trên một bản thử có database riêng:

```bash
WEB_PORT=8011 CORE_PORT=8110 CORE_DATA=/tmp/wtc-test-core docker compose -p wtc-test up -d --build --wait
WTC_WEB=http://127.0.0.1:8011 python3 -m unittest discover -s web/tests/EndToEnd -v
docker compose -p wtc-test down -v
```
