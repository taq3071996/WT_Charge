# Thiết kế: App PWA WT Charge

> **Cập nhật cuối ngày 27/12/2026 [Đã chốt]:** app đã gộp hẳn vào Laravel như phương án A ban đầu, mở ở `/app/`. Thư mục `App/` và cổng 8200 không còn. Các điểm "điều chỉnh" bên dưới về vị trí code và cổng chỉ còn giá trị lịch sử; phần giỏ hàng, dải thông báo và khóa gọi Core vẫn đúng. Cách chạy: `docs/setup/app.md`.

Trạng thái: đã duyệt và đã làm, kèm điều chỉnh bên dưới. Ngày: 27/12/2026.

> **Điều chỉnh khi duyệt [Đã chốt]: không sửa web Laravel hiện có.** Chỗ nào bên dưới khác với phần này thì theo phần này:
>
> - Code mới nằm trong `App/`. `App/server` nạp Laravel của web (chỉ đọc) và thêm API `/api/app/`, chạy ở cổng 8200. Tài khoản, database và quy tắc nghiệp vụ vẫn là một.
> - App mở ở `/` của cổng 8200, không phải `/app/`.
> - Giỏ hàng vẫn lưu theo từng thiết bị như web đang làm, chưa chung giữa điện thoại và máy tính.
> - Web chưa có dải thông báo "đang sạc". Gói, đơn hàng, xe, chuyến đi và kết quả sạc vẫn hiện ở cả hai bên.
> - Khóa gọi Core suy ra từ `INTERNAL_SESSIONS_KEY` sẵn có, không thêm `INTERNAL_CORE_KEY`.

Ký hiệu: **[Đã chốt]** là quyết định của chủ dự án, **[Đề xuất]** là lựa chọn của người thiết kế và có thể sửa.

## 1. Mục đích

Khách dùng web và app song song, trên cùng một tài khoản. Web tiện để xem và mua trên máy tính. App tiện khi đứng ở trạm: mở từ màn hình chính, quét QR và sạc.

**Mục tiêu**

- Web và app dùng chung tài khoản và database Laravel. **[Đã chốt]**
- Thay đổi ở một bên hiện ở bên kia trong khoảng 5 giây khi trang đang mở.
- Quét QR trực tiếp bằng camera trong app.
- App có đủ tính năng dành cho khách của web, cài được trên Android và iPhone, không qua store.

**Không làm trong đợt này:** trang quản trị, thông báo đẩy, sạc hoặc mua hàng khi mất mạng, nối trụ sạc thật, đăng lên store.

**Coi là hỏng nếu:** có tài khoản chỉ dùng được ở một bên, một phiên sạc bị trừ kWh hai lần, hoặc web hiện tại bị mất tính năng.

## 2. Phương án đã xét

| Phương án | Đánh đổi |
|---|---|
| **A. App nằm trong Laravel, mở ở `/app/`** **[Đã chốt]** | Một địa chỉ, một hệ thống đăng nhập, một HTTPS. Phải viết thêm API và sửa cách Core nhận người dùng |
| B. Giữ App ở cổng riêng, Laravel cấp token | Dời ít code hơn, nhưng có hai địa chỉ và VNPay khó quay về app |
| C. Biến web hiện tại thành PWA | Ít code nhất, nhưng giao diện vẫn là trang web |

## 3. Kiến trúc

```
Web (Blade) ──┐
              ├── Laravel ── database chung (tài khoản, gói, giỏ, đơn, xe, chuyến đi, phiên sạc)
App (/app/) ──┘      │ ▲
        lệnh sạc     ▼ │ hỏi kWh còn lại, báo kết quả phiên sạc (đã có)
                  Core (MoPhong) ── trụ mô phỏng
```

- Điện thoại chỉ nói chuyện với Laravel. Core không cần mở ra ngoài.
- Giao diện App chuyển từ `App/public/` sang `web/public/app/`, vẫn là HTML, CSS và JavaScript thuần, tách `app.js` thành nhiều module theo màn hình. **[Đề xuất]**
- `App/serve.py` không còn cần. Sau khi app mới chạy đủ, thư mục `App/` chỉ còn README trỏ sang chỗ mới. **[Đề xuất]**

### Đăng nhập

- App dùng cookie phiên của Laravel và mã CSRF như web, không lưu token trong `localStorage`.
- Đăng nhập trên app luôn bật "ghi nhớ". App cài trên iPhone có thể không dùng chung cookie với Safari, nên có thể phải đăng nhập riêng một lần.
- Khách chưa đăng nhập vẫn xem được gói, trạm và lập lịch trình, đúng bảng phân quyền. Quét, sạc, giỏ hàng và tài khoản thì cần đăng nhập.
- Tài khoản quản trị đăng nhập vào app sẽ thấy thông báo mời dùng web.

### Laravel gọi Core

- Laravel gửi kèm khóa bí mật mới `INTERNAL_CORE_KEY`, cùng mã, email, vai trò của người dùng và dung lượng pin của xe đã chọn.
- Ở chế độ `laravel`, Core chỉ tin người dùng do Laravel gửi kèm khóa đúng. API đăng nhập và 5 tài khoản riêng của Core bị tắt. Chế độ `standalone` giữ nguyên để chạy test của Core.
- Core tắt thì app và web vẫn chạy, chỉ phần sạc báo "Hệ thống trụ sạc đang tạm ngắt".
- **Ràng buộc:** khi xử lý một lệnh sạc, Core gọi ngược lại Laravel. Laravel phải xử lý được nhiều yêu cầu cùng lúc, nếu không hai bên chờ nhau. Docker đã đặt `PHP_CLI_SERVER_WORKERS: 4`; chạy tay thì phải đặt biến này và thêm `--no-reload`.

### Đồng bộ web và app

- `GET /api/app/summary` trả số kWh còn lại, số món trong giỏ và phiên sạc đang chạy. Trang đang mở hỏi lại mỗi 5 giây, màn hình đang sạc hỏi mỗi 2 giây, ẩn trang thì dừng.
- Web có thêm một dải thông báo trên mọi trang khi khách đang sạc: trạm, số kWh, % pin và link mở app.
- Giỏ hàng chuyển từ session sang bảng `cart_items` (người dùng, gói, số lượng; mỗi gói một dòng). Các trang giỏ hàng của web giữ nguyên cách dùng.

## 4. Màn hình

Thanh tab: **Trang chủ · Trạm · Quét QR (nút giữa) · Gói sạc · Tài khoản**. Giữ màu và phong cách của App cũ.

```
┌──────────────────────┐  ┌──────────────────────┐
│ Chào An              │  │ Quét QR trụ sạc    ✕ │
│ ┌──────────────────┐ │  │ ┌──────────────────┐ │
│ │ Còn 82,5 kWh     │ │  │ │                  │ │
│ │ [Mua thêm]       │ │  │ │  camera trực tiếp│ │
│ └──────────────────┘ │  │ │     ┌─────┐      │ │
│ ⚡ Đang sạc STN_001 › │  │ │     └─────┘      │ │
│ Trạm gần bạn       › │  │ └──────────────────┘ │
│ Lập lịch trình     › │  │ [Đèn]  [Chọn ảnh QR] │
│ Phiên sạc gần đây    │  │ Nhập mã: [_________] │
├──────────────────────┤  ├──────────────────────┤
│ ⌂    ⌖   (▣)   ▤   ◉ │  │ ⌂    ⌖   (▣)   ▤   ◉ │
└──────────────────────┘  └──────────────────────┘
```

| Nhóm | Màn hình |
|---|---|
| Tài khoản | Đăng nhập, đăng ký, hồ sơ, xe của tôi (thêm, sửa, xóa), đăng xuất |
| Sạc | Quét QR, thông tin cổng và chọn xe, đang sạc, biên nhận, lịch sử sạc |
| Trạm | Bản đồ và danh sách, lọc, trạm gần nhất theo vị trí, chi tiết trạm |
| Gói sạc | Danh sách và lọc, chi tiết, giỏ hàng, đặt hàng, đơn hàng, gói của tôi, lịch sử mua |
| Lịch trình | Nhập chuyến đi, kết quả kèm bản đồ, lưu, chuyến đã lưu |
| Cài app | Nút cài trên Android, hướng dẫn từng bước trên iPhone |

**Quét QR**

- Mở camera sau, đọc mã bằng `jsQR` ngay trên máy và không gửi hình lên máy chủ. Tắt camera khi rời màn hình.
- Không có quyền camera hoặc không có HTTPS thì hiện lý do, vẫn chọn ảnh hoặc nhập mã được.
- Mã QR giữ dạng `WTC:STN_001:1`.

**Thanh toán**

- Có thanh toán thử nghiệm và VNPay như web. Nút nào chưa được cấu hình thì ẩn.
- Thanh toán VNPay bắt đầu từ app sẽ quay về màn hình đơn hàng trong app. App tự hỏi lại trạng thái đơn khi được mở lại, phòng trường hợp điện thoại mở VNPay ở cửa sổ khác.

## 5. API

Dùng lại API sẵn có cho gói, đơn hàng, gói của tôi và tìm địa chỉ. API mới nằm dưới `/api/app/`, để không trùng `/api/stations` của web:

| API | Việc |
|---|---|
| `POST register`, `login`, `logout`; `GET me` | Tài khoản |
| `GET summary` | Dữ liệu đồng bộ |
| `GET/POST/PATCH/DELETE cart` ; `POST checkout` | Giỏ hàng, đặt hàng |
| `POST orders/{id}/vnpay` | Lấy link VNPay |
| `GET/POST/PUT/DELETE vehicles` | Xe của tôi |
| `GET stations`, `stations/{code}` | Trạm và tình trạng cổng từ Core; Core tắt thì dùng dữ liệu của web |
| `GET connectors/{code}/{no}` ; `POST sessions` ; `GET sessions/{id}` ; `POST sessions/{id}/stop` | Sạc, chuyển tiếp sang Core |
| `GET charging-history` | Lịch sử, đọc từ database Laravel |
| `POST trips/plan`, `trips` ; `GET trips`, `trips/{id}` | Lịch trình |

- Quy tắc nghiệp vụ dùng chung một chỗ cho web và app. Phần kiểm tra và tính lịch trình đang nằm trong `routes/trips.php` sẽ tách ra service để cả hai cùng gọi.
- Khách chỉ thấy dữ liệu của mình, dữ liệu của người khác trả 404 như code hiện tại.
- Chặn dò mật khẩu 5 lần sai mỗi phút, dùng chung với web.

## 6. Cài đặt và HTTPS

- Thêm icon PNG 180, 192 và 512 px. Manifest có phạm vi `/app/`.
- Service worker chỉ lưu khung giao diện, không lưu dữ liệu API. Mất mạng thì app vẫn mở và báo đang ngoại tuyến.
- Leaflet được chép vào dự án, không tải từ CDN. Hình nền bản đồ vẫn cần mạng.
- Để thử trên điện thoại, dùng Cloudflare Tunnel trỏ vào Laravel, và Laravel phải nhận đúng HTTPS sau tunnel. Đưa lên máy chủ thật là việc riêng.

## 7. Kiểm thử

- Test Laravel cho toàn bộ API mới, giỏ hàng trong database và quyền sở hữu dữ liệu. Các test web hiện có vẫn phải qua.
- Test Core: từ chối khi thiếu hoặc sai khóa, nhận đúng người dùng, không trừ kWh hai lần.
- Chạy thật trên trình duyệt cỡ điện thoại: đăng ký trên web → mua gói → đăng nhập app → thấy kWh → quét QR → sạc → web hiện phiên đang sạc → dừng → hai bên cùng số kWh.
- Camera và việc cài app phải thử trên điện thoại thật, cần chủ dự án làm cùng.

## 8. Thứ tự làm

1. Tài khoản chung, Core nhận người dùng từ Laravel, dời App vào `/app/`.
2. Camera quét QR và luồng sạc.
3. Giỏ hàng chung, mua gói, thanh toán.
4. Trạm, xe, lịch trình.
5. Đồng bộ hai chiều, dải thông báo trên web.
6. Icon, cài app, ngoại tuyến, kiểm thử toàn luồng.

## 9. Để người làm tự quyết

Cách chia module JavaScript, tên class, chi tiết giao diện từng màn hình trong phong cách hiện có, và câu chữ thông báo.
