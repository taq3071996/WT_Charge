# Bảng phân quyền hệ thống (Role Matrix) - WT Charge

Tài liệu này xác định quyền truy cập và thao tác của từng vai trò người dùng trong hệ thống WT Charge (Giai đoạn 1 - Đã thống nhất với nhóm CSDL/API).

## 1. Các vai trò (Roles)
- **Khách vãng lai (Guest):** Người dùng chưa đăng nhập.
- **Thành viên (Customer / User):** Chủ xe điện đã đăng ký tài khoản và đăng nhập.
- **Quản trị viên (Admin):** Người quản lý gói sạc, đơn hàng, trạm sạc và xem thống kê hệ thống.
- **Hệ thống Core (Internal API):** Ứng dụng di động / máy chủ OCPP 1.6 kết nối qua API nội bộ có khóa bí mật (`internal key`).

---

## 2. Ma trận phân quyền chi tiết

| Nhóm chức năng | Chức năng / Đường dẫn | Khách vãng lai (Guest) | Thành viên (User) | Quản trị viên (Admin) | Hệ thống Core (API) |
| :--- | :--- | :---: | :---: | :---: | :---: |
| **Xác thực & Tài khoản** | Đăng ký tài khoản | ✅ | ❌ | ❌ | ❌ |
| | Đăng nhập | ✅ | ❌ | ❌ | ❌ |
| | Đăng xuất | ❌ | ✅ | ✅ | ❌ |
| | Xem / sửa hồ sơ cá nhân | ❌ | ✅ | ✅ | ❌ |
| | Quản lý "Xe của tôi" (dung lượng pin, mức tiêu hao) | ❌ | ✅ (chỉ xe của mình) | ✅ (chỉ xe của mình) | ❌ |
| **Cửa hàng gói sạc** | Xem danh sách, lọc, chi tiết gói sạc | ✅ | ✅ | ✅ | ❌ |
| | Thêm vào giỏ hàng | ❌ (yêu cầu đăng nhập) | ✅ | ❌ | ❌ |
| | Đặt hàng & thanh toán thử nghiệm | ❌ | ✅ | ❌ | ❌ |
| | Xem "Gói của tôi" (số kWh còn lại, hạn dùng) & lịch sử mua | ❌ | ✅ (chỉ của mình) | ❌ | ❌ |
| **Bản đồ & Tìm đường** | Xem bản đồ 100 trạm sạc & bộ lọc | ✅ | ✅ | ✅ | ❌ |
| | Tìm trạm gần nhất & vẽ tuyến đường | ✅ | ✅ | ✅ | ❌ |
| **Lịch trình chuyến đi** | Nhập chuyến đi & xem kết quả lịch trình, gói gợi ý | ✅ | ✅ | ✅ | ❌ |
| | Lưu chuyến đi & xem lại chuyến đã lưu | ❌ | ✅ (chỉ của mình) | ❌ | ❌ |
| **Sạc & Phiên sạc** | Nút "Mô phỏng phiên sạc" (thay tạm core) | ❌ | ✅ | ✅ | ❌ |
| | Lấy hạn mức kWh (`GET /api/internal/users/{id}/quota`) | ❌ | ❌ | ❌ | ✅ (cần API Key) |
| | Báo kết quả phiên sạc (`POST /api/internal/charging-sessions`) | ❌ | ❌ | ❌ | ✅ (cần API Key) |
| **Trang Quản trị (Admin)** | Truy cập khu vực `/admin/*` | ❌ (403) | ❌ (403) | ✅ | ❌ |
| | Quản lý gói sạc (Thêm / Sửa / Ẩn) | ❌ (403) | ❌ (403) | ✅ | ❌ |
| | Quản lý đơn hàng (Xem / Cập nhật trạng thái) | ❌ (403) | ❌ (403) | ✅ | ❌ |
| | Quản lý trạm sạc (Thêm / Sửa / Đổi trạng thái) | ❌ (403) | ❌ (403) | ✅ | ❌ |
| | Xem thống kê doanh thu, số kWh đã bán & đã sạc | ❌ (403) | ❌ (403) | ✅ | ❌ |
| | Xem log kWh vượt hạn mức (nếu có) | ❌ (403) | ❌ (403) | ✅ | ❌ |

---

## 3. Quy tắc kiểm tra bảo mật & xử lý lỗi
1. **Chặn truy cập trái phép:** Khách vãng lai hoặc Thành viên cố tình truy cập các route thuộc `routes/admin.php` sẽ bị chặn và trả về lỗi **403 Forbidden** (hoặc chuyển hướng về trang đăng nhập nếu chưa đăng nhập).
2. **Bảo vệ dữ liệu cá nhân:** Thành viên chỉ xem/sửa được `vehicles`, `orders`, `user_packages`, và `trips` có `user_id` khớp với tài khoản đang đăng nhập.
3. **API nội bộ cho Core:** Hai endpoint trong `routes/internal.php` bắt buộc xác thực bằng khóa bí mật đọc từ file `.env`, không dùng phiên đăng nhập trình duyệt.
4. **Tính toàn vẹn số kWh:**
   - Gói sắp hết hạn sẽ được trừ trước.
   - `session_code` là duy nhất; gửi lặp cùng mã thì trả kết quả cũ, không trừ hai lần.
   - Số kWh còn lại không bao giờ âm; phần vượt được ghi nhận để Admin theo dõi.
