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
- **Giai đoạn 2, layout và chi tiết gói (26/12/2026):** dùng AI để viết layout chung `web/resources/views/layouts/app.blade.php`, menu máy tính và điện thoại, trang chi tiết gói và test.
- **Giai đoạn 3, các trang mua gói (26/12/2026):** dùng AI để viết danh sách và bộ lọc gói, gợi ý gói theo số kWh của chuyến đi, giỏ hàng, trang đặt hàng, trang đơn hàng, trang Gói của tôi, trang Lịch sử mua, test và chụp ảnh màn hình.
- **Sau kiểm thử, breadcrumb (28/12/2026):** dùng AI để viết component breadcrumb, đưa vào layout chung, viết test và xem thử ở màn hình máy tính và 360px.

## Vũ Thị Ngọc Ánh - Lịch trình và kiểm thử

- **Giai đoạn 1–2 (24–25/12/2026):** dùng AI hỗ trợ hoàn thiện giao diện lịch trình, form nhập thông tin, validation và thông báo lỗi.
- **Giai đoạn 3 (25/12/2026):** dùng AI hỗ trợ xây dựng giao diện lịch sử chuyến đi và tích hợp bản đồ Leaflet với dữ liệu minh họa.
- **Kiểm thử (25/12/2026):** dùng AI hỗ trợ viết test, sửa lỗi và thao tác Git. Kết quả thực tế: 16/16 test đạt, 44 assertions.

## Nguyễn Thị Xuân Mai - Cơ sở dữ liệu, đơn hàng, thanh toán, API

- **Giai đoạn 0, cấu hình (25/12/2026):** dùng AI (Claude) để viết `.env.example`, `phpunit.xml` và sửa conflict khi nhóm chuyển sang SQLite.
- **Giai đoạn 0, Docker (26/12/2026):** dùng AI để viết `docker/`, `docker-compose.yml` và hướng dẫn `docs/setup/docker.md`. Mai tự build và chạy trên máy Windows.
- **Giai đoạn 1 (25/12/2026):** dùng AI để thiết kế ERD và viết migration.
- **Giai đoạn 2 (25/12/2026):** dùng AI để viết model, seeder và API gói sạc; ngày 26/12 bổ sung API tìm kiếm và danh mục.
- **Giai đoạn 3 (25/12/2026):** dùng AI để viết dịch vụ đơn hàng, thanh toán thử nghiệm, kWh, API cho core và test; ngày 26/12 bổ sung VNPay sandbox.
- **Giai đoạn 4 (25/12/2026):** dùng AI để viết trang mô phỏng phiên sạc. Mai tự chạy thử với core của Sơn trên máy.
- **Giai đoạn 5 (25/12/2026):** dùng AI để viết dữ liệu demo và báo cáo phần CSDL.
- **Đọc PR của Tài (26/12/2026):** dùng AI để đọc và chạy thử PR #17 trước khi duyệt.
- **Sau kiểm thử, D15 (28/12/2026):** dùng AI để chuyển trang mô phỏng phiên sạc sang layout chung và viết test.

## Mai Hải Sơn - Core liên kết trụ sạc (mô phỏng)

- **Mô phỏng trụ và App (25/12/2026):** dùng AI (Claude Code) để viết bản mô phỏng trụ sạc và Core trong `MoPhong/` (trạng thái cổng theo OCPP 1.6 rút gọn, công tơ kWh, tự dừng khi hết gói, trừ kWh qua API nội bộ của web) và webapp giao diện điện thoại trong `App/` (đọc ảnh QR `WTC:mã trạm:số cổng`, liên kết trụ, theo dõi phiên, biên nhận). Logic trừ kWh được đối chiếu với `QuotaService` của Mai; có 14 test tự động và đã chạy thử trọn luồng trên máy cá nhân.
- **Sửa lỗi VNPay (27/12/2026):** dùng AI (Claude Code) để đọc PR #20, viết test tái hiện lỗi 422 khi giao dịch thứ hai thất bại sau khi đơn đã thanh toán, và sửa `PaymentService`.
