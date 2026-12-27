# App: WT Charge (webapp giao diện app điện thoại)

App chạy trên nền web nhưng giao diện giống một ứng dụng điện thoại. Có thể cài ra màn hình chính như một PWA. Dữ liệu dùng chung với trang điều khiển trụ (MoPhong) và, ở chế độ `laravel`, dùng chung với website.

```
python serve.py          # http://127.0.0.1:8200
python serve.py --lan    # cho điện thoại cùng Wi-Fi vào thử
```

Cần chạy Core trước (`MoPhong/server.py`). Mọi lời gọi `/api/...` được `serve.py` chuyển tiếp sang Core, trừ `/api/sim/...`.

## Luồng sử dụng

1. **Đăng nhập** bằng tài khoản demo, ví dụ `an@wtcharge.test` / `demo12345`.
2. **Quét QR:** tải ảnh QR của trụ lên (chụp bằng camera điện thoại hoặc chọn ảnh). Mã được đọc ngay trên trình duyệt bằng `jsQR`. Nếu không có ảnh thì nhập mã `WTC:STN_001:1`, hoặc chọn trạm từ danh sách.
3. **Liên kết trụ:** App → Core → Trụ. App hiện trạng thái cổng, công suất, số kWh còn lại và danh sách kiểm tra: cổng sẵn sàng, không có phiên khác, gói còn kWh.
4. **Bắt đầu sạc:** App chờ trụ nhận súng, sau đó hiện vòng pin, số kWh, công suất, thời gian, phần còn lại của gói và giá trị tạm tính.
5. **Dừng sạc** (hoặc phiên tự dừng): App hiện biên nhận gồm số kWh đã trừ, số kWh còn lại và **giá trị đã trừ quy đổi ra tiền** (theo giá gói, mặc định 3.800 đ/kWh).
6. Ngoài ra có màn hình **Lịch sử** và **Tài khoản**.

## Lấy ảnh QR để thử

Mở http://127.0.0.1:8100, bấm vào một ô cổng, chọn **Tải ảnh QR (PNG)**, rồi tải ảnh đó lên ở màn hình Quét QR của App. Cũng có thể mở ảnh QR trên máy tính rồi dùng điện thoại chụp lại màn hình.

## Cấu trúc

| File | Nội dung |
|---|---|
| `serve.py` | Phục vụ `public/` và chuyển tiếp API sang Core (`WTC_CORE_URL`, mặc định `http://127.0.0.1:8100`) |
| `public/index.html`, `app.css`, `app.js` | Ứng dụng một trang: đăng nhập, trang chủ, quét QR, trạm, liên kết trụ, đang sạc, biên nhận, lịch sử, tài khoản |
| `public/vendor/jsQR.js` | Thư viện đọc QR (giấy phép Apache-2.0) |
| `public/manifest.webmanifest`, `sw.js` | PWA: cài lên màn hình chính, lưu sẵn giao diện |
