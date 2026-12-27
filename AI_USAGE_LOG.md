# AI Usage Log

## Đinh Thị Yến Nhi - Dữ liệu trạm sạc và bản đồ

- **Thành viên:** Đinh Thị Yến Nhi (MSSV: 88242020348).
- **Phạm vi hỗ trợ:** dùng AI hỗ trợ tạo/chuẩn hóa dữ liệu mô phỏng trạm sạc, nút giao và đoạn đường
- **Kiểm tra:** số lượng bản ghi được đối chiếu với CSV (100 trạm, 40 nút giao, 205 đoạn đường); kiểm tra đồ thị vô hướng cho kết quả 140/140 đỉnh liên thông; khoảng cách và sai số trong bảng calibration được tính từ dữ liệu mô phỏng.
- **Giới hạn sử dụng:** dữ liệu và khoảng cách tham chiếu là mô phỏng phục vụ nghiên cứu/trình diễn; các mốc tham chiếu được chọn quanh khoảng cách đồ thị để kiểm tra quy trình và ngưỡng sai số, không phải dữ liệu vận hành hoặc số đo thực địa độc lập. Mã nguồn được rà soát và điều chỉnh cho cấu trúc Laravel 11 của dự án.
## Lê Văn Anh Tài - Giao diện chung và cửa hàng

- **Giai đoạn 0 (24/12/2026):** dùng AI để cài môi trường chạy web trên máy cá nhân, thêm bộ màu thương hiệu vào `web/tailwind.config.js` và viết trang chủ tạm `web/resources/views/welcome.blade.php`.
- **Giai đoạn 1, component dùng chung (24/12/2026):** dùng AI để viết các component nút, ô nhập, ô chọn, thẻ và nhãn trạng thái trong `web/resources/views/components/`, cùng trang xem thử `/ui`. Từng phần được xem lại trên máy cá nhân trước khi commit.
- **Giai đoạn 1, wireframe cửa hàng (24/12/2026):** dùng AI để tạo wireframe 6 trang cửa hàng (danh sách gói, chi tiết gói, giỏ hàng, đặt hàng, gói của tôi, lịch sử mua) trong `docs/shop/wireframes/`.

## Mai Hải Sơn - Core liên kết trụ sạc (mô phỏng)

- **Mô phỏng trụ và App (25/12/2026):** dùng AI (Claude Code) để viết bản mô phỏng trụ sạc và Core trong `MoPhong/` (trạng thái cổng theo OCPP 1.6 rút gọn, công tơ kWh, tự dừng khi hết gói, trừ kWh qua API nội bộ của web) và webapp giao diện điện thoại trong `App/` (đọc ảnh QR `WTC:mã trạm:số cổng`, liên kết trụ, theo dõi phiên, biên nhận). Logic trừ kWh được đối chiếu với `QuotaService` của Mai; có 14 test tự động và đã chạy thử trọn luồng trên máy cá nhân.
