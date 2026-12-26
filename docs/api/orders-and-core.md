# API gói sạc, đơn hàng và API nối core

Người phụ trách: Nguyễn Thị Xuân Mai. Route nằm trong `web/routes/internal.php`.

## 1. API cho core (Mai và Sơn)

Mỗi lời gọi gửi khóa trong header `X-Internal-Key`. Khóa đọc từ `web/.env`, mỗi API một khóa: `INTERNAL_QUOTA_KEY`, `INTERNAL_SESSIONS_KEY`. Sai hoặc thiếu khóa: 401.

### `GET /api/internal/users/{id}/quota`

```json
{"max_kwh": 35.5}
```

Tổng kWh còn lại của các gói còn hạn. Không có tài khoản: 404.

### `POST /api/internal/charging-sessions`

```json
{
  "session_code": "CP01-000123",
  "user_id": 2,
  "station_code": "STN_001",
  "kwh": 12.5,
  "started_at": "2026-12-25T08:00:00+07:00",
  "ended_at": "2026-12-25T08:40:00+07:00"
}
```

Trả về 200:

```json
{"session_code": "CP01-000123", "kwh": 12.5, "deducted_kwh": 12.5, "excess_kwh": 0, "remaining_kwh": 23}
```

| Trường hợp | Kết quả |
| --- | --- |
| Gửi lại cùng `session_code` | 200, đúng kết quả cũ, không trừ lần hai. Core cứ gửi lại khi lỗi mạng |
| `session_code` đã dùng cho `user_id` khác | 422 |
| Dữ liệu sai (kWh âm, kết thúc trước khi bắt đầu...) | 422, kèm `errors` |
| Sạc nhiều hơn số còn lại | 200, phần vượt ở `excess_kwh`, số còn lại bằng 0 |

- Thời gian phải kèm múi giờ (`+07:00` hoặc `Z`). Thiếu múi giờ thì web hiểu là UTC.
- kWh lấy tối đa 3 chữ số thập phân.
- Hạn dùng của gói xét tại `started_at`, nên phiên báo muộn vẫn trừ đúng gói.
- Hai phiên của cùng một khách chạy song song sẽ cùng nhận một `max_kwh`. Phần vượt vẫn được ghi lại, nhưng core nên chỉ cho mỗi khách một phiên tại một thời điểm.

## 2. API gói sạc (Tài và Ánh)

| API | Kết quả |
| --- | --- |
| `GET /api/packages` | Các gói đang bán. Từ khóa: `q` (không cần dấu). Lọc: `category`, `min_kwh`, `max_kwh`, `min_price`, `max_price`, `min_days`, `max_unit_price`. Sắp xếp: `sort=price`, `-price`, `kwh`, `-kwh`, `-validity_days` |
| `GET /api/categories` | Các danh mục gói |
| `GET /api/packages/{id}` | Một gói |
| `GET /api/packages/suggest?kwh=20` | Gói nhỏ nhất đủ dùng, `null` nếu không gói nào đủ |

Trang danh sách gói (Blade) có thể gọi thẳng, không cần qua API:

```php
$filters = $request->validate(PackageSearch::rules());
$packages = PackageSearch::query($filters)->get();
```

## 3. API đơn hàng (Tài), cần đăng nhập

| API | Việc |
| --- | --- |
| `POST /api/orders` | Tạo đơn: `{"items": [{"package_id": 1, "quantity": 2}], "customer": {"name": "", "phone": "", "email": ""}}`. `customer` có thể bỏ |
| `GET /api/orders`, `GET /api/orders/{code}` | Lịch sử mua, chi tiết đơn |
| `POST /api/orders/{code}/cancel` | Hủy đơn đang chờ |
| `POST /api/orders/{code}/payments` | Mở giao dịch thử nghiệm, trả `transaction_ref` |
| `POST /api/payments/{transaction_ref}/confirm` | `{"success": true}`: đơn thành `paid`, cộng kWh |
| `GET /api/my/packages` | Gói của tôi và `remaining_kwh` |
| `GET /api/my/charging-sessions` | Lịch sử sạc |

Gọi từ JavaScript cần hai header: `Accept: application/json` và `X-CSRF-TOKEN: {{ csrf_token() }}`. Trong controller Blade, có thể gọi thẳng `OrderService` và `PaymentService` thay cho API.

Giá luôn tính lại từ CSDL. Tài khoản `admin` không đặt hàng được, theo bảng phân quyền.

## 4. VNPay sandbox

| Địa chỉ | Việc |
| --- | --- |
| `POST /orders/{code}/vnpay` (`route('vnpay.pay', $order)`) | Khách đăng nhập gọi, chuyển sang trang VNPay |
| `GET /payments/vnpay/return` | Trình duyệt của khách quay về, rồi chuyển tới trang đơn hàng |
| `GET /payments/vnpay/ipn` | Máy chủ VNPay báo kết quả, trả `RspCode` theo quy định của VNPay |

Dành cho giao diện của Tài. Nút trên trang đơn hàng đang chờ thanh toán:

```blade
<form method="POST" action="{{ route('vnpay.pay', $order) }}">
    @csrf
    <x-button type="submit" class="w-full">Thanh toán qua VNPay</x-button>
</form>
```

Hoặc trong controller, ngay sau khi tạo đơn: `return redirect()->away($vnpay->start($order, $request->ip()));` với `$vnpay` là `VnpayService`. `$vnpay->isConfigured()` cho biết có nên hiện nút hay không.

Cấu hình trong `web/.env`: `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET`. Trên máy cá nhân đặt `VNPAY_CONFIRM_ON_RETURN=true`, vì VNPay không gọi IPN tới localhost được. Khi có địa chỉ công khai thì đặt `false`.

Giao dịch có trạng thái `refund_needed` là khách đã trả tiền nhưng đơn đã hủy hoặc đã trả trước đó. Quản trị viên cần xem và hoàn tiền.
