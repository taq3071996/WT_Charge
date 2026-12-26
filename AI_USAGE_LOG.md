# AI Usage Log

## Lê Văn Anh Tài - Giao diện chung và cửa hàng

- **Giai đoạn 0 (24/12/2026):** dùng AI để cài môi trường chạy web trên máy cá nhân, thêm bộ màu thương hiệu vào `web/tailwind.config.js` và viết trang chủ tạm `web/resources/views/welcome.blade.php`.
- **Giai đoạn 1, component dùng chung (24/12/2026):** dùng AI để viết các component nút, ô nhập, ô chọn, thẻ và nhãn trạng thái trong `web/resources/views/components/`, cùng trang xem thử `/ui`. Từng phần được xem lại trên máy cá nhân trước khi commit.
- **Giai đoạn 1, wireframe cửa hàng (24/12/2026):** dùng AI để tạo wireframe 6 trang cửa hàng (danh sách gói, chi tiết gói, giỏ hàng, đặt hàng, gói của tôi, lịch sử mua) trong `docs/shop/wireframes/`.
- **Giai đoạn 2, layout và chi tiết gói (26/12/2026):** dùng AI để viết layout chung `web/resources/views/layouts/app.blade.php`, menu máy tính và điện thoại, trang chi tiết gói và test.
- **Giai đoạn 3, các trang mua gói (26/12/2026):** dùng AI để viết danh sách và bộ lọc gói, gợi ý gói theo số kWh của chuyến đi, giỏ hàng, trang đặt hàng, trang đơn hàng, trang Gói của tôi, trang Lịch sử mua, test và chụp ảnh màn hình.

## Nguyễn Thị Xuân Mai - Cơ sở dữ liệu, đơn hàng, thanh toán, API

- **Giai đoạn 0, cấu hình (25/12/2026):** dùng AI (Claude) để viết `.env.example`, `phpunit.xml` và sửa conflict khi nhóm chuyển sang SQLite.
- **Giai đoạn 0, Docker (26/12/2026):** dùng AI để viết `docker/`, `docker-compose.yml` và hướng dẫn `docs/setup/docker.md`.
- **Giai đoạn 1 (25/12/2026):** dùng AI để thiết kế ERD và viết migration.
- **Giai đoạn 2 (25/12/2026):** dùng AI để viết model, seeder, API gói sạc; ngày 26/12 bổ sung API tìm kiếm và danh mục.
- **Giai đoạn 3 (25/12/2026):** dùng AI để viết dịch vụ đơn hàng, thanh toán, kWh, API cho core và test; ngày 26/12 bổ sung VNPay sandbox.
- **Giai đoạn 4 (25/12/2026):** dùng AI để viết trang mô phỏng phiên sạc. Mai tự chạy migrate, test và chạy thử với core của Sơn trên máy.
- **Giai đoạn 5 (25/12/2026):** dùng AI để viết dữ liệu demo và báo cáo phần CSDL.
- **Đọc PR của Tài (26/12/2026):** dùng AI để đọc và chạy thử PR #17 trước khi duyệt.
