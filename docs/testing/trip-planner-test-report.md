
# TRIP PLANNER - FUNCTIONAL TEST REPORT

## 1. Thông tin kiểm thử

- Dự án: WT Charge
- Chức năng: Trip Planner
- Người kiểm thử: Vũ Thị Ngọc Ánh
- Ngày kiểm thử: 25–26/12/2026
- Branch: feat/trip-planner-anh
- Commit kiểm thử mới nhất: 1543bbc
- Môi trường: Localhost, Laravel, Windows
- Kiểm thử responsive: iPhone 16 (393 x 852 px), DevTools

## 2. Kết quả kiểm thử tự động

Lệnh thực hiện:

`php artisan test`

| Nội dung | Kết quả |
|---|---:|
| Trip Planner Feature Tests | 33/33 |
| Example Tests | 2/2 |
| Tổng số test thành công | 35/35 |
| Assertions | 182 |
| Test thất bại | 0 |
| Thời gian thực hiện | 1.63 giây |

### 2.1. Tiến độ kiểm thử

| Phiên bản | Tests passed | Assertions |
|---|---:|---:|
| Kiểm thử ban đầu | 27/27 | 79 |
| Đồng bộ giới hạn địa điểm với database | 29/29 | 83 |
| Mở rộng danh sách xe điện | 32/32 | 165 |
| Việt hóa thông báo validation | 32/32 | 165 |
| Khôi phục giao diện dùng chung | 32/32 | 165 |
| Cải tiến lịch sử chuyến đi | 35/35 | 182 |

### 2.2. Phạm vi kiểm thử bổ sung

- Địa điểm có đúng 150 ký tự được chấp nhận.
- Địa điểm vượt quá 150 ký tự bị từ chối.
- Toàn bộ 23 mẫu xe được backend chấp nhận.
- Trang kết quả hiển thị đúng tên của 23 mẫu xe.
- Form hiển thị đủ 8 nhóm hãng xe.
- Trang báo lỗi hiển thị đúng tên Geely EX5.
- Hiển thị chuyến đi minh họa.
- Hiển thị trạng thái lịch sử trống.
- Hiển thị nhiều chuyến đi.
- Hiển thị trạng thái chuyến đi không khả thi và lý do.
- Các test cũ vẫn hoạt động sau khi cải tiến chức năng.

## 3. Kết quả kiểm thử thủ công

### 3.1. Kiểm thử chức năng và giao diện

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

### 3.2. Kiểm thử validation tiếng Việt

| ID | Nội dung kiểm thử | Kết quả thực tế | Trạng thái |
|---|---|---|---|
| TC12 | Bỏ trống điểm xuất phát | Vui lòng nhập điểm xuất phát. | PASS |
| TC13 | Bỏ trống điểm đến | Vui lòng nhập điểm đến. | PASS |
| TC14 | Không chọn mẫu xe | Vui lòng chọn mẫu xe điện. | PASS |
| TC15 | Bỏ trống mức pin | Vui lòng nhập mức pin hiện tại. | PASS |
| TC16 | Nhập mức pin -4% | Mức pin phải nằm trong khoảng từ 0 đến 100%. | PASS |
| TC17 | Nhập mức pin 120% | Mức pin phải nằm trong khoảng từ 0 đến 100%. | PASS |
| TC18 | Nhập mức pin 85.9% | Vui lòng nhập mức pin là số nguyên. | PASS |
| TC19 | Nhập Biên Hòa, Đà Lạt, BYD Dolphin, pin 80% | Chuyển đến trang kết quả và hiển thị đúng thông tin | PASS |

Kết quả: 8/8 trường hợp kiểm thử thành công.

### 3.3. Kiểm thử lại responsive

- Ngày kiểm thử: 26/12/2026.
- Môi trường: DevTools, chế độ mô phỏng mobile.
- Kích thước mục tiêu: 393 x 852 px.
- Thực hiện sau khi mở rộng danh sách xe và Việt hóa validation.

| ID | Nội dung kiểm thử | Trạng thái |
|---|---|---|
| TC20 | Form không bị tràn ngang | PASS |
| TC21 | Chữ và các ô nhập liệu hiển thị đầy đủ | PASS |
| TC22 | Danh sách hãng xe có thể cuộn và lựa chọn | PASS |
| TC23 | Thông báo validation tiếng Việt hiển thị bình thường | PASS |
| TC24 | Nút Lập kế hoạch hoạt động | PASS |
| TC25 | Trang kết quả không bị tràn ngang | PASS |
| TC26 | Bản đồ hiển thị và tương tác được | PASS |
| TC27 | Trang báo lỗi hiển thị phù hợp | PASS |
| TC28 | Trang lịch sử hiển thị phù hợp | PASS |

Kết quả: 9/9 trường hợp kiểm thử thành công
theo xác nhận của người kiểm thử.

### 3.4. Kiểm thử điều hướng lịch sử chuyến đi

- Ngày kiểm thử: 26/12/2026.
- Phiên bản: 1543bbc.

| ID | Nội dung kiểm thử | Kết quả thực tế | Trạng thái |
|---|---|---|---|
| TC29 | Nhấn Xem chi tiết minh họa | Mở trang kết quả | PASS |
| TC30 | Nhấn Lập kế hoạch chuyến đi mới | Mở form nhập thông tin | PASS |
| TC31 | Nhấn Quay lại lập kế hoạch chuyến đi | Quay về form nhập thông tin | PASS |
| TC32 | Kiểm tra nút Xóa chuyến đi | Nút bị vô hiệu hóa đúng thiết kế | PASS |

Kết quả: 4/4 trường hợp kiểm thử thành công
theo xác nhận của người kiểm thử.

### 3.5. Lưu ý về phạm vi kiểm thử

- Kết quả PASS chỉ áp dụng cho phạm vi đã kiểm tra.
- Kiểm thử mobile được thực hiện bằng chế độ mô phỏng,
  chưa kiểm thử trên thiết bị thật.
- Kiểm thử responsive sau lần cải tiến lịch sử mới nhất
  cần được thực hiện lại.
- Kiểm thử JavaScript validation được thực hiện thủ công
  trên trình duyệt.
- Bản đồ vẫn sử dụng tuyến minh họa TP Hồ Chí Minh – Đà Lạt.
- Chưa xác nhận độ chính xác của tuyến đường thực tế.
- Dữ liệu lịch sử hiện tại là dữ liệu minh họa.
- Dữ liệu nhiều chuyến đi và lịch sử trống được kiểm tra
  bằng dữ liệu truyền trực tiếp vào view trong test.
- Chưa kiểm thử thao tác lưu và xóa dữ liệu thật trên SQLite.

## 4. Lỗi phát hiện và khắc phục

### BUG-01: Không phát hiện địa điểm trùng nhau khi khác chữ hoa, chữ thường

- Điểm xuất phát: Biên Hòa.
- Điểm đến: Biên hòa.
- Kết quả mong đợi: Hiển thị thông báo lỗi.
- Kết quả ban đầu: Vẫn chuyển sang trang kết quả.
- Nguyên nhân: Điều kiện so sánh phân biệt chữ hoa,
  chữ thường.
- File xử lý: web/routes/trips.php.
- Giải pháp:
  - Chuẩn hóa chữ hoa và chữ thường.
  - Loại bỏ khoảng trắng thừa khi so sánh.
  - Bổ sung hai test chống tái diễn lỗi.
- Kết quả kiểm thử lại: PASS.
- Trạng thái: FIXED.

### BUG-02: Test hiển thị tên xe thất bại sau khi thay đổi giao diện

- Kết quả mong đợi: Hiển thị đúng VinFast VF 5.
- Kết quả ban đầu: Tên xe hiển thị đúng nhưng test thất bại.
- Nguyên nhân: Test so sánh chuỗi HTML chính xác,
  trong khi thuộc tính id và value nằm trên hai dòng.
- File xử lý: web/resources/views/trip-planner-result.blade.php.
- Giải pháp: Đồng nhất định dạng thẻ input với test hiện tại.
- Kết quả kiểm thử lại: PASS.
- Trạng thái: FIXED.

### BUG-03: Nguồn bản đồ thay thế không hiển thị

- Thử nghiệm nguồn bản đồ CARTO Voyager.
- Kết quả: Bản đồ nền không tải đúng với cấu hình hiện tại.
- Giải pháp: Khôi phục nguồn OpenStreetMap ban đầu.
- Kiểm thử tự động sau khi khôi phục: 32/32 PASS.
- Trạng thái: ROLLED BACK.
- Vấn đề lựa chọn nguồn bản đồ phù hợp vẫn cần rà soát.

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

- Tạo file cấu hình: web/config/trip_vehicles.php.
- Phân nhóm lựa chọn xe theo hãng.
- Đồng bộ form, backend, trang kết quả và trang báo lỗi.
- Giữ nguyên mã của các mẫu VinFast trước đó.
- Chưa gán thông số kỹ thuật pin và chuẩn đầu sạc.
- Chưa xác nhận khả năng tương thích với trạm sạc thực tế.

### 5.3. Việt hóa thông báo validation

- Bổ sung JavaScript xử lý thông báo validation.
- Sử dụng Constraint Validation API và setCustomValidity.
- Hiển thị thông báo tiếng Việt cho các trường bắt buộc.
- Kiểm tra mức pin trong khoảng từ 0 đến 100%.
- Kiểm tra mức pin là số nguyên.
- Xóa thông báo lỗi cũ khi người dùng thay đổi dữ liệu.
- Giữ nguyên validation phía backend.
- Không thay đổi schema database.
- Kiểm thử thủ công: 8/8 PASS.
- Commit: 8c16ff5.

### 5.4. Kiểm thử lại giao diện responsive

- Kiểm tra form nhập liệu.
- Kiểm tra danh sách xe điện.
- Kiểm tra thông báo validation.
- Kiểm tra trang kết quả và bản đồ.
- Kiểm tra trang báo lỗi và lịch sử.
- Kết quả: 9/9 PASS trên môi trường mô phỏng.

### 5.5. Khôi phục giao diện dùng chung

- Khôi phục web/tailwind.config.js theo origin/main.
- Khôi phục web/resources/views/ui.blade.php theo origin/main.
- Giữ nguyên giao diện riêng của Trip Planner.
- Tôn trọng phạm vi phân công giao diện dùng chung của nhóm.
- Kiểm tra diff xác nhận hai file giống origin/main
  tại thời điểm khôi phục.
- Kiểm thử tự động: 32/32 PASS.
- Commit: 3f0402e.

### 5.6. Cải tiến lịch sử chuyến đi

- Chuyển dữ liệu minh họa từ Blade sang route.
- Sử dụng @forelse để hiển thị danh sách chuyến đi.
- Hỗ trợ trạng thái lịch sử trống.
- Phân biệt chuyến đi khả thi và không khả thi.
- Hỗ trợ hiển thị lý do không khả thi.
- Xử lý các trường thông tin chưa có dữ liệu.
- Cải tiến CSS responsive riêng cho trang lịch sử.
- Giữ cảnh báo dữ liệu minh họa.
- Giữ nút xóa ở trạng thái vô hiệu hóa.
- Bổ sung ba bài kiểm thử tự động.
- Kiểm thử tự động: 35/35 PASS, 182 assertions.
- Kiểm thử điều hướng thủ công: 4/4 PASS.
- Commit: 1543bbc.
- Chưa kết nối database thực tế.

## 6. Theo dõi các vấn đề và tiến độ xử lý

| ID | Nội dung | Trạng thái |
|---|---|---|
| P01 | Bản đồ chưa thay đổi theo địa điểm nhập | Pending integration |
| P02 | Tuyến đường và trạm sạc sử dụng dữ liệu minh họa | Pending integration |
| P03 | Rà soát nguồn bản đồ thể hiện Hoàng Sa và Trường Sa | Pending |
| P04 | Chưa tích hợp thuật toán tính lộ trình | Pending integration |
| P05 | Chưa kết nối database lịch sử chuyến đi | Pending integration |
| P06 | Chưa hoàn thiện lưu và xóa chuyến đi thực tế | Pending integration |
| P07 | Gợi ý gói sạc vẫn sử dụng dữ liệu minh họa | Pending integration |
| P08 | Thông báo validation mặc định bằng tiếng Anh | RESOLVED |
| P09 | Chưa tích hợp thông số pin và mức tiêu thụ của từng mẫu xe | Pending integration |
| P10 | Chưa xác nhận chuẩn sạc tương thích giữa xe và trạm | Pending integration |
| P11 | Kiểm thử lại responsive sau khi mở rộng hãng xe | COMPLETED |
| P12 | Khôi phục bộ màu dùng chung theo phân công | RESOLVED |
| P13 | Giao diện lịch sử chỉ hiển thị một chuyến đi cố định | RESOLVED |
| P14 | Kết nối lịch sử chuyến đi với tài khoản đăng nhập | Pending integration |
| P15 | Kiểm thử lại responsive sau khi cải tiến lịch sử | COMPLETED - 6/6 PASS |

## 7. Tổng hợp kết quả kiểm thử mới nhất

| Hạng mục | Kết quả |
|---|---:|
| Kiểm thử tự động | 35/35 PASS |
| Assertions | 182 |
| Test thất bại | 0 |
| Kiểm thử validation tiếng Việt | 8/8 PASS |
| Kiểm thử lại responsive trước cải tiến lịch sử | 9/9 PASS |
| Kiểm thử điều hướng lịch sử | 4/4 PASS |
| Số hãng xe hỗ trợ lựa chọn | 8 |
| Số mẫu xe hỗ trợ lựa chọn | 23 |
| Kiểm thử lại responsive lịch sử | 6/6 PASS |

## 8. Kết luận

- Hoàn thành kiểm thử form nhập liệu, validation,
  điều hướng và bố cục responsive trong phạm vi đã kiểm tra.
- Phát hiện và khắc phục lỗi so sánh địa điểm.
- Đồng bộ giới hạn dữ liệu địa điểm với schema database.
- Mở rộng hỗ trợ lựa chọn 8 hãng và 23 mẫu xe điện.
- Hoàn thành Việt hóa thông báo validation.
- Khôi phục giao diện dùng chung theo phân công của nhóm.
- Chuẩn bị giao diện lịch sử hỗ trợ nhiều chuyến đi,
  trạng thái trống và trạng thái không khả thi.
- Toàn bộ 35 test tự động đều thành công,
  với 182 assertions và không có test thất bại.
- Chưa xác nhận độ chính xác của thuật toán, bản đồ,
  trạm sạc và dữ liệu lịch sử thực tế.
- Hoàn thành kiểm thử lại responsive cho giao diện lịch sử mới: 6/6 PASS.
- Cần kiểm thử tích hợp sau khi các thành viên
  hoàn thành những chức năng liên quan.


## 9. Kiểm thử tích hợp hệ thống ngày 27/12/2026

### 9.1. Thông tin kiểm thử

- Người kiểm thử: Vũ Thị Ngọc Ánh.
- Ngày kiểm thử: 27/12/2026.
- Branch: test/full-integration-anh.
- Commit tích hợp: e4e1e61.
- Môi trường: Windows, Laragon, Laravel, SQLite, Localhost.
- Phạm vi: Trip Planner, thuật toán lập lịch trình, xác thực tài khoản, quản lý xe, lịch sử chuyến đi và cửa hàng gói sạc.

### 9.2. Kết quả kiểm thử tự động

| Giai đoạn | Tests passed | Assertions |
|---|---:|---:|
| Hoàn thiện tích hợp gói sạc | 125/125 | 596 |
| Tích hợp thuật toán lập lịch trình | 162/162 | 1677 |
| Tích hợp đăng nhập và quản lý xe | 173/173 | 1775 |

- Tổng số test thất bại tại phiên bản cuối: 0.
- Thời gian kiểm thử cuối: 21.31 giây.
- Build frontend: SUCCESS.
- Database migration: SUCCESS.

### 9.3. Kết quả kiểm thử thủ công

| ID | Nội dung kiểm thử | Kết quả thực tế | Trạng thái |
|---|---|---|---|
| ITC01 | Đăng nhập tài khoản khách hàng | Đăng nhập thành công | PASS |
| ITC02 | Thêm phương tiện cá nhân | Xe mới xuất hiện trong danh sách | PASS |
| ITC03 | Lập lịch trình TP.HCM - Đà Lạt | Hiển thị kết quả tính toán | PASS |
| ITC04 | Hiển thị bản đồ và trạm sạc | Hiển thị tuyến đường và 2 điểm dừng sạc | PASS |
| ITC05 | Gợi ý gói sạc | Gợi ý gói Khởi đầu 40 kWh | PASS |
| ITC06 | Lưu chuyến đi | Lưu thành công và hiển thị chi tiết | PASS |
| ITC07 | Xem lịch sử chuyến đi | Hiển thị chuyến đi vừa lưu | PASS |
| ITC08 | Lập lịch trình với mức pin 5% | Hiển thị cảnh báo không khả thi | PASS |
| ITC09 | Điều hướng sang cửa hàng gói sạc | Truyền đúng nhu cầu sạc và gợi ý gói | PASS |
| ITC10 | Đăng xuất | Đăng xuất thành công | PASS |

Kết quả: 10/10 test case thành công.

### 9.4. Dữ liệu kiểm thử hành trình

- Điểm xuất phát: TP. Hồ Chí Minh.
- Điểm đến: Đà Lạt, Lâm Đồng.
- Phương tiện: VinFast VF5 - Test.
- Dung lượng pin: 37.23 kWh.
- Mức tiêu thụ: 15 kWh/100 km.
- Mức pin ban đầu: 60%.
- Mức pin dự phòng: 15%.

| Thông số | Kết quả hiển thị |
|---|---|
| Tổng quãng đường | 363 km |
| Tổng thời gian | 5 giờ 43 phút |
| Số điểm dừng sạc | 2 |
| Tổng năng lượng cần sạc | 38.8 kWh |
| Mức pin khi đến đích | 18% |
| Gói sạc đề xuất | Khởi đầu - 40 kWh |
| Giá gói sạc | 160.000 VND |
| Thời hạn gói | 30 ngày |

Các kết quả trên được ghi nhận từ hệ thống mô phỏng, chưa xác nhận độ chính xác với hành trình thực tế.

### 9.5. Minh chứng kiểm thử

- [ITC01 - Đăng nhập](evidence/2026-12-27/TC01_Login_PASS.png)
- [ITC02 - Thêm phương tiện](evidence/2026-12-27/TC02_Add_Vehicle_PASS.png)
- [ITC03, ITC04, ITC05 - Kết quả lập lịch trình](evidence/2026-12-27/TC03_TC04_TC05_Trip_Result_PASS.webp)
- [ITC06 - Lưu chuyến đi](evidence/2026-12-27/TC06_Save_Trip_PASS.webp)
- [ITC07 - Lịch sử chuyến đi](evidence/2026-12-27/TC07_Trip_History_PASS.webp)
- [ITC08 - Chuyến đi không khả thi](evidence/2026-12-27/TC08_Infeasible_Trip_PASS.webp)
- [ITC09 - Tích hợp cửa hàng gói sạc](evidence/2026-12-27/TC09_Package_Shop_Integration_PASS.webp)
- [ITC10 - Đăng xuất](evidence/2026-12-27/TC10_Logout_PASS.png)

### 9.6. Kiểm thử lại lỗi đăng nhập HTTP 405

- GitHub Issue: #22.
- Lỗi ban đầu: Không thể đăng nhập do HTTP 405.
- Kết quả sau tích hợp: Đăng nhập thành công.
- Retest: PASS.
- Trạng thái: Đã xác nhận trên nhánh kiểm thử local, chờ xác nhận trên main.

### 9.7. Cập nhật tiến độ tích hợp

| ID | Nội dung | Trạng thái cập nhật |
|---|---|---|
| P01 | Bản đồ thay đổi theo địa điểm nhập | PASS |
| P02 | Hiển thị tuyến đường và trạm sạc theo kết quả tính toán | PASS trong phạm vi mô phỏng |
| P04 | Tích hợp thuật toán lập lịch trình | COMPLETED |
| P05 | Kết nối database lịch sử chuyến đi | PASS |
| P06 | Lưu và xóa chuyến đi | Lưu PASS, xóa chưa xác nhận |
| P07 | Gợi ý gói sạc từ database | PASS |
| P09 | Tích hợp thông số phương tiện | PASS với xe kiểm thử |
| P14 | Kết nối lịch sử với tài khoản đăng nhập | PASS |

Các vấn đề chưa được xác nhận vẫn giữ trạng thái theo dõi.

### 9.8. Các vấn đề cần rà soát

| ID | Nội dung | Mức độ | Trạng thái |
|---|---|---|---|
| OBS01 | Thời gian lịch sử có dấu hiệu lệch múi giờ | Low | Cần xác minh |
| OBS02 | Định dạng số thập phân chưa đồng nhất | Low | Cần cải tiến |
| OBS03 | Tổng thời gian sạc và thời gian từng trạm chênh 1 phút, có thể do làm tròn | Low | Cần xác minh |
| OBS04 | Thông báo giới hạn dung lượng pin bằng tiếng Anh | Low | Cần cải tiến |
| OBS05 | Chức năng xóa chuyến đi | Chưa đánh giá | Cần kiểm thử |

### 9.9. Kết luận kiểm thử tích hợp

- Hoàn thành tích hợp các chức năng liên quan đến Trip Planner trên nhánh kiểm thử local.
- Kiểm thử tự động: 173/173 PASS, 1775 assertions.
- Kiểm thử thủ công: 10/10 PASS.
- Tổng số ảnh minh chứng tích hợp: 8.
- Không ghi nhận test case thất bại trong phạm vi kiểm thử trên.
- Cần kiểm thử lại sau khi hợp nhất các chức năng vào main.
- Chưa xác nhận độ chính xác của dữ liệu tuyến đường, trạm sạc và khả năng tương thích sạc trong điều kiện thực tế.
