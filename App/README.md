# App WT Charge (PWA)

App cho khách hàng, chạy trên nền web và cài được lên màn hình chính Android và iPhone, không cần lên store. App dùng **chung tài khoản và database với web**: đăng ký ở đâu cũng đăng nhập được cả hai nơi, mua gói trên web thì app thấy kWh ngay, sạc trên app thì web thấy số kWh đã trừ.

App không sửa file nào của `web/`.

## Chạy

Chỉ cần **Docker Desktop** đang mở. Chạy ở thư mục gốc:

```bash
docker compose up -d --build --wait                    # web và database
docker compose -f App/docker-compose.yml up -d --wait  # Core và App
```

Trên Windows có thể bấm đúp `chay-app-mophong.cmd`, file này chạy cả hai lệnh rồi mở trình duyệt.

| Phần | Địa chỉ |
|---|---|
| App | http://localhost:8200 |
| Web | http://localhost:8000 |
| Trang điều khiển trụ (Core) | http://localhost:8100 |

Tài khoản demo: `an`, `binh`, `chi`, `dung` + `@wtcharge.test`, mật khẩu `demo12345`. Không phải chép khóa: Core và App tự đọc khóa từ dữ liệu của web.

- Cổng bị chiếm: đặt `WEB_PORT`, `CORE_PORT` hoặc `APP_PORT`, ví dụ `WEB_PORT=8001 docker compose up -d --build --wait`. PowerShell: `$env:WEB_PORT=8001`, rồi chạy lệnh.
- Vừa `git pull`: chạy lại hai lệnh trên, thêm `--force-recreate` ở lệnh thứ hai.
- Tắt: `docker compose -f App/docker-compose.yml down`, rồi `docker compose down`. Dữ liệu vẫn còn.
- Sửa file trong `App/`: chỉ cần tải lại trang. Sửa `MoPhong/`: `docker compose -f App/docker-compose.yml restart core`.
- Core tắt thì App vẫn chạy, chỉ phần sạc báo tạm ngắt.

## Mở trên điện thoại

Camera và việc cài app chỉ hoạt động qua HTTPS. Cách nhanh nhất là dùng Cloudflare Tunnel:

```bash
cloudflared tunnel --url http://localhost:8200
```

Mở địa chỉ `https://….trycloudflare.com` vừa hiện ra trên điện thoại, rồi vào **Tài khoản → Cài app** để xem hướng dẫn. Địa chỉ này đổi sau mỗi lần chạy, nên icon đã cài chỉ dùng được đến khi tắt tunnel. Muốn cài lâu dài thì cần tên miền cố định.

Khi tunnel đang bật, ai có địa chỉ cũng vào được, kể cả bằng tài khoản demo. Xong việc thì tắt đi.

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
Điện thoại ── App/server (cổng 8200) ── Laravel của web + database chung
                      └── Core (cổng 8100) ── trụ mô phỏng
```

| File | Nội dung |
|---|---|
| `server/index.php` | Trả file tĩnh, nạp Laravel của web, chỉ mở những đường dẫn App cần |
| `server/routes.php`, `server/src/` | API `/api/app/…`, dùng lại model và service của web |
| `server/src/CoreClient.php` | Gọi Core thay cho khách đã đăng nhập |
| `public/js/main.js` | Bảng màn hình, điều hướng, đồng bộ mỗi 5 giây |
| `public/js/*.js` | Mỗi file một nhóm màn hình |
| `public/sw.js` | Lưu giao diện để mở được khi mất mạng. Thêm file giao diện mới thì thêm vào `SHELL` và tăng số ở `CACHE` |

App dựa vào các lớp của web như `Cart`, `OrderService`, `TripPlanningService` và `AuthController`. Đổi tên hàm của chúng thì sửa cả `server/src/` và chạy lại test.

## Kiểm thử

Test tạo tài khoản, đơn hàng và phiên sạc mới, nên hãy trỏ vào một bộ web, Core và App riêng để thử:

```bash
WTC_APP=http://127.0.0.1:8210 WTC_WEB=http://127.0.0.1:8011 python3 -m unittest discover -s App/tests -v
```

Cách dựng bản thử, dùng database riêng:

```bash
WEB_PORT=8011 docker compose -p wtc-test up -d --wait
WEB_VOLUME=wtc-test_web_data WEB_NETWORK=wtc-test_default CORE_DATA=/tmp/wtc-test-core CORE_PORT=8110 APP_PORT=8210 \
  docker compose -p wtc-test-app -f App/docker-compose.yml up -d --wait
```
