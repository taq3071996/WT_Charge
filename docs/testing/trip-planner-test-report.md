
# TRIP PLANNER - FUNCTIONAL TEST REPORT

## 1. Thông tin kiểm thử

- Dự án: WT Charge
- Chức năng: Trip Planner
- Người kiểm thử: Vũ Thị Ngọc Ánh
- Ngày kiểm thử: 25/12/2026
- Branch: feat/trip-planner-anh
- Môi trường: Localhost, Laravel, Windows
- Kiểm thử responsive: iPhone 16 (393 x 852 px), DevTools

## 2. Kết quả kiểm thử tự động

Lệnh thực hiện:

`php artisan test`

| Nội dung | Kết quả |
|---|---:|
| Trip Planner Feature Tests | 25/25 |
| Example Tests | 2/2 |
| Tổng số test thành công | 27/27 |
| Assertions | 79 |
| Test thất bại | 0 |
| Thời gian thực hiện | 2.47 giây |

## 3. Kết quả kiểm thử thủ công

| ID | Nội dung kiểm thử | Kết quả thực tế | Trạng thái |
|---|---|---|---|
| TC01 | Nhập thông tin hợp lệ | Hiển thị đúng thông tin đã nhập | PASS |
| TC02 | Nhấn Tính toán lại | Quay về form nhập thông tin | PASS |
| TC03 | Điểm xuất phát trùng điểm đến | Hiển thị thông báo lỗi sau khi sửa | PASS - RETEST |
| TC04 | Bỏ trống điểm xuất phát | Trình duyệt ngăn gửi form | PASS |
| TC05 | Nhập mức pin 120% | Trình duyệt ngăn gửi form | PASS |
| TC06 | Chuyển đến lịch sử chuyến đi | Hiển thị trang lịch sử minh họa | PASS |
| TC07.1 | Giao diện lịch sử trên mobile | Bố cục hiển thị phù hợp | PASS |
| TC07.2 | Form nhập thông tin trên mobile | Không phát hiện tràn ngang | PASS |
| TC07.3 | Trang kết quả trên mobile | Bố cục hiển thị phù hợp | PASS |
| TC07.4 | Trang báo lỗi trên mobile | Hiển thị đúng thông báo lỗi | PASS |

Lưu ý: Kết quả PASS chỉ áp dụng cho phạm vi chức năng
và giao diện đã kiểm tra. Kiểm thử mobile được thực hiện
bằng chế độ mô phỏng, chưa kiểm thử trên thiết bị thật.

## 4. Lỗi phát hiện và khắc phục

### BUG-01: Không phát hiện địa điểm trùng nhau khi khác chữ hoa, chữ thường

- Điểm xuất phát: Biên Hòa
- Điểm đến: Biên hòa
- Kết quả mong đợi: Hiển thị thông báo lỗi.
- Kết quả ban đầu: Vẫn chuyển sang trang kết quả.
- Nguyên nhân: Điều kiện so sánh phân biệt chữ hoa,
  chữ thường.
- File xử lý: web/routes/trips.php
- Giải pháp:
  - Chuẩn hóa chữ hoa và chữ thường.
  - Loại bỏ khoảng trắng thừa khi so sánh.
  - Bổ sung hai test chống tái diễn lỗi.
- Kết quả kiểm thử lại: PASS.
- Trạng thái: FIXED.

## 5. Các vấn đề còn tồn tại

| ID | Nội dung | Trạng thái |
|---|---|---|
| P01 | Bản đồ chưa thay đổi theo địa điểm nhập | Pending integration |
| P02 | Tuyến đường và trạm sạc sử dụng dữ liệu minh họa | Pending integration |
| P03 | Rà soát nguồn bản đồ thể hiện Hoàng Sa và Trường Sa | Pending |
| P04 | Chưa tích hợp thuật toán tính lộ trình | Pending integration |
| P05 | Chưa kết nối database lịch sử chuyến đi | Pending integration |
| P06 | Chưa hoàn thiện lưu và xóa chuyến đi thực tế | Pending integration |
| P07 | Gợi ý gói sạc vẫn sử dụng dữ liệu minh họa | Pending integration |
| P08 | Thông báo validation mặc định của trình duyệt bằng tiếng Anh | UI improvement |

## 6. Kết luận

- Hoàn thành kiểm thử form nhập liệu, validation,
  điều hướng và bố cục responsive trong phạm vi đã kiểm tra.
- Phát hiện và khắc phục lỗi so sánh địa điểm.
- Toàn bộ 27 test tự động hiện tại đều thành công.
- Chưa xác nhận độ chính xác của thuật toán, bản đồ,
  trạm sạc và dữ liệu lịch sử thực tế.
- Cần thực hiện kiểm thử tích hợp sau khi các thành viên
  hoàn thành những chức năng liên quan.
