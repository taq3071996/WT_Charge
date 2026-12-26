# TRIP PLANNER - FUNCTIONAL TEST REPORT

## 1. Thông tin kiểm thử

- Dự án: WT Charge
- Chức năng: Trip Planner
- Người kiểm thử: Vũ Thị Ngọc Ánh
- Ngày kiểm thử: 25–26/12/2026
- Branch: feat/trip-planner-anh
- Commit kiểm thử mới nhất: daa1943
- Môi trường: Localhost, Laravel, Windows
- Kiểm thử responsive: iPhone 16 (393 x 852 px), DevTools

## 2. Kết quả kiểm thử tự động

Lệnh thực hiện:

`php artisan test`

| Nội dung | Kết quả |
|---|---:|
| Trip Planner Feature Tests | 30/30 |
| Example Tests | 2/2 |
| Tổng số test thành công | 32/32 |
| Assertions | 165 |
| Test thất bại | 0 |
| Thời gian thực hiện | 2.96 giây |

### 2.1. Tiến độ kiểm thử

| Phiên bản | Tests passed | Assertions |
|---|---:|---:|
| Kiểm thử ban đầu | 27/27 | 79 |
| Đồng bộ giới hạn địa điểm với database | 29/29 | 83 |
| Mở rộng danh sách xe điện | 32/32 | 165 |

### 2.2. Phạm vi kiểm thử bổ sung

- Địa điểm có đúng 150 ký tự được chấp nhận.
- Địa điểm vượt quá 150 ký tự bị từ chối.
- Toàn bộ 23 mẫu xe được backend chấp nhận.
- Trang kết quả hiển thị đúng tên của 23 mẫu xe.
- Form hiển thị đủ 8 nhóm hãng xe.
- Trang báo lỗi hiển thị đúng tên Geely EX5.
- Các test cũ vẫn hoạt động sau khi mở rộng.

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
| TC08 | Kiểm tra danh sách hãng xe | Hiển thị đủ 8 nhóm hãng | PASS |
| TC09 | Chọn Geely EX5 | Chọn xe thành công | PASS |
| TC10 | Nhập Biên Hòa, Đà Lạt, Geely EX5, pin 80% | Trang kết quả hiển thị đúng thông tin | PASS |
| TC11 | Kiểm tra bản đồ sau khi mở rộng hãng xe | Bản đồ minh họa tải bình thường | PASS |

Lưu ý:

- Kết quả PASS chỉ áp dụng cho phạm vi đã kiểm tra.
- Kiểm thử mobile được thực hiện bằng chế độ mô phỏng,
  chưa kiểm thử trên thiết bị thật.
- Chưa kiểm thử lại responsive sau khi mở rộng hãng xe.
- Bản đồ vẫn sử dụng tuyến minh họa TP Hồ Chí Minh – Đà Lạt.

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

### BUG-02: Test hiển thị tên xe thất bại sau khi thay đổi giao diện

- Test: test_result_displays_updated_trip_information.
- Kết quả mong đợi: Hiển thị đúng VinFast VF 5.
- Kết quả ban đầu: Tên xe hiển thị đúng nhưng test thất bại.
- Nguyên nhân: Test so sánh chuỗi HTML chính xác,
  trong khi thuộc tính id và value nằm trên hai dòng.
- File xử lý: web/resources/views/trip-planner-result.blade.php
- Giải pháp: Đồng nhất định dạng thẻ input với test hiện tại.
- Kết quả kiểm thử lại: PASS.
- Trạng thái: FIXED.

## 5. Các cải tiến đã thực hiện

### 5.1. Đồng bộ giới hạn dữ liệu

- Giới hạn điểm xuất phát và điểm đến: 150 ký tự.
- Đồng bộ frontend và backend với schema database.
- Bổ sung kiểm thử giá trị biên.

### 5.2. Mở rộng danh sách xe điện

| Hãng xe | Số mẫu xe |
|---|---:|
| VinFast | 6 |
| Tesla | 2 |
| BYD | 3 |
| Hyundai | 2 |
| Kia | 2 |
| BMW | 2 |
| Mercedes-Benz | 4 |
| Geely | 2 |
| Tổng cộng | 23 |

- Tạo file cấu hình dùng chung: web/config/trip_vehicles.php.
- Phân nhóm lựa chọn xe theo hãng.
- Đồng bộ form, backend, trang kết quả và trang báo lỗi.
- Giữ nguyên mã của các mẫu VinFast trước đó.
- Chưa gán thông số kỹ thuật pin và chuẩn đầu sạc.
- Chưa xác nhận khả năng tương thích với trạm sạc thực tế.

## 6. Các vấn đề còn tồn tại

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
| P09 | Chưa tích hợp thông số pin và mức tiêu thụ của từng mẫu xe | Pending integration |
| P10 | Chưa xác nhận chuẩn sạc tương thích giữa xe và trạm | Pending integration |
| P11 | Chưa kiểm thử lại responsive sau khi mở rộng hãng xe | Pending retest |

## 7. Kết luận

- Hoàn thành kiểm thử form nhập liệu, validation,
  điều hướng và bố cục responsive trong phạm vi đã kiểm tra.
- Phát hiện và khắc phục lỗi so sánh địa điểm.
- Đồng bộ giới hạn dữ liệu địa điểm với schema database.
- Mở rộng hỗ trợ lựa chọn 8 hãng và 23 mẫu xe điện.
- Toàn bộ 32 test tự động đều thành công,
  với 165 assertions và không có test thất bại.
- Chưa xác nhận độ chính xác của thuật toán, bản đồ,
  trạm sạc và dữ liệu lịch sử thực tế.
- Cần thực hiện kiểm thử tích hợp sau khi các thành viên
  hoàn thành những chức năng liên quan.