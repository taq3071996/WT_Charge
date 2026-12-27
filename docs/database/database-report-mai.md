# Báo cáo phần cơ sở dữ liệu và nghiệp vụ

- **Thành viên:** Nguyễn Thị Xuân Mai (MSSV: 88242020349)
- **Phạm vi:** CSDL, đơn hàng, thanh toán thử nghiệm, số kWh, API cho core

## 1. Thiết kế CSDL

Hệ thống dùng SQLite, chia thành 5 nhóm bảng. Sơ đồ đầy đủ ở [erd.md](erd.md).

| Nhóm | Bảng |
| --- | --- |
| Tài khoản | `users`, `vehicles` |
| Bán hàng | `categories`, `packages`, `orders`, `order_items`, `payments` |
| kWh | `user_packages`, `charging_sessions`, `charging_session_deductions` |
| Bản đồ | `stations`, `junctions`, `roads` |
| Lịch trình | `trips`, `trip_stops` |

Các quyết định chính:

1. **Tiền lưu bằng số nguyên (đồng)**, tránh sai số làm tròn của số thực.
2. **kWh lưu bằng `decimal` 3 chữ số thập phân**, tức chính xác đến 1 Wh. Khi trừ, chương trình đổi sang Wh và tính bằng số nguyên.
3. **Đơn hàng chép lại tên gói, giá, kWh và hạn dùng lúc mua.** Quản trị viên sửa gói sau này không làm đổi đơn cũ.
4. **Mỗi gói đã mua là một dòng trong `user_packages`**, có số còn lại và hạn dùng riêng.
5. **Bảng `charging_session_deductions`** ghi phiên nào trừ vào gói nào. Một phiên có thể trừ từ nhiều gói.

## 2. Luồng mua gói

Tạo đơn (`pending`) → mở giao dịch thử nghiệm hoặc VNPay sandbox → xác nhận thành công → đơn thành `paid` và cộng kWh.

Cập nhật đơn và cộng kWh nằm trong cùng một transaction: hoặc xong cả hai, hoặc không có gì thay đổi. Xác nhận lặp không cộng hai lần nhờ hai lớp:

- SQLite chỉ cho một transaction ghi tại một thời điểm. `RowLock` giữ quyền ghi trước khi đọc, nên lời gọi thứ hai phải chờ và thấy giao dịch đã xử lý.
- CSDL có ràng buộc duy nhất trên `(order_item_id, unit_no)`.

## 3. Luồng trừ kWh

1. Giữ quyền ghi (`RowLock`), để các phiên của cùng một khách trừ lần lượt.
2. Nếu `session_code` đã có thì trả lại kết quả cũ.
3. Lấy các gói còn hạn lúc bắt đầu sạc, gói sắp hết hạn đứng trước, rồi trừ dần.
4. Phần vượt ghi vào `kwh_excess` để quản trị viên xem.

Số kWh không bao giờ âm, và trigger của SQLite chặn thêm một lớp. Luôn đúng: `kwh = kwh_deducted + kwh_excess`.

## 4. Kiểm thử

Chạy trên SQLite. Kết quả: 36 test của phần này đều đạt.

| Tiêu chí | Cách kiểm tra | Kết quả |
| --- | --- | --- |
| Trọn luồng xem gói, đặt hàng, cộng kWh | Mua 2 gói 40 kWh và 1 gói 100 kWh | Cộng đúng 180 kWh |
| Xác nhận lặp không cộng hai lần | Gửi 8 xác nhận cùng lúc cho đơn 80 kWh | Cộng 80 kWh, một lần |
| Phiên gửi lặp chỉ trừ một lần | Gửi 8 lần cùng lúc một phiên 10 kWh | Trừ 10 kWh, 8 kết quả giống nhau |
| kWh không âm | Gửi cùng lúc 8 phiên, tổng 80 kWh, khi còn 72,5 kWh | Còn 0, phần vượt được ghi lại |
| Số liệu khớp | Đã mua − đã trừ − còn lại trên dữ liệu demo | Bằng 0 |

Các phép thử gửi cùng lúc được chạy thủ công qua HTTP trên máy phát triển.

## 5. Dữ liệu demo

`php artisan migrate:fresh --seed` tạo lại toàn bộ: 2 danh mục, 3 gói, 100 trạm, 40 nút giao, 205 đoạn đường, 5 tài khoản, 8 đơn hàng và 6 phiên sạc. Dữ liệu demo đi qua đúng các lớp nghiệp vụ, không ghi thẳng vào bảng.

## 6. Giới hạn

- Thanh toán chỉ chạy ở môi trường thử nghiệm. Kết quả VNPay được kiểm tra bằng chữ ký HMAC-SHA512, đã thử thành công trên sandbox thật (đơn WT-1010 và WT-1011). IPN mới có test tự động.
- Giá, hạn dùng và trạm sạc là số liệu giả định.
- Chưa có hoàn tiền. Đơn đã thanh toán không hủy được.
- Hai phiên sạc song song của một khách có thể vượt gói. Hệ thống ghi lại phần vượt chứ không ngăn trước.
