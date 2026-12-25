# ERD - CSDL WT Charge

Người phụ trách: Nguyễn Thị Xuân Mai. Trạng thái: **chờ cả nhóm duyệt**. CSDL: SQLite.

```mermaid
erDiagram
    users ||--o{ vehicles : "có xe"
    users ||--o{ orders : "đặt"
    users ||--o{ user_packages : "sở hữu"
    users ||--o{ charging_sessions : "sạc"
    users ||--o{ trips : "lưu"
    orders ||--|{ order_items : "gồm"
    orders ||--o{ payments : "thanh toán"
    categories |o--o{ packages : "nhóm"
    packages ||--o{ order_items : "được mua"
    packages ||--o{ user_packages : "loại gói"
    packages |o--o{ trips : "gợi ý"
    order_items ||--o{ user_packages : "tạo ra"
    charging_sessions ||--o{ charging_session_deductions : "trừ"
    user_packages ||--o{ charging_session_deductions : "bị trừ"
    stations |o--o{ charging_sessions : "tại"
    vehicles |o--o{ trips : "đi bằng"
    trips ||--o{ trip_stops : "gồm"
    stations ||--o{ trip_stops : "dừng tại"

    users {
        bigint id PK
        string email UK
        string role "customer, admin"
        string phone
    }
    vehicles {
        bigint id PK
        bigint user_id FK
        decimal battery_kwh
        decimal consumption_kwh_per_100km
    }
    categories {
        bigint id PK
        string slug UK
        string name
    }
    packages {
        bigint id PK
        bigint category_id FK
        string code UK
        decimal kwh
        bigint price "đồng"
        int validity_days
        boolean is_active
    }
    orders {
        bigint id PK
        string code UK "WT-1001"
        bigint user_id FK
        string customer_name
        string status "pending, paid, cancelled"
        bigint total_amount "đồng"
        decimal total_kwh
        timestamp paid_at
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint package_id FK
        bigint unit_price "chép lúc mua"
        decimal unit_kwh "chép lúc mua"
        int validity_days "chép lúc mua"
        int quantity
    }
    payments {
        bigint id PK
        bigint order_id FK
        string transaction_ref UK
        string method "test, vnpay"
        string status "pending, success, failed, refund_needed"
        bigint amount "đồng"
        string gateway_transaction_no
        string gateway_response_code
    }
    user_packages {
        bigint id PK
        bigint user_id FK
        bigint order_item_id FK "UK cùng unit_no"
        int unit_no
        decimal kwh_total
        decimal kwh_remaining "0 đến kwh_total"
        timestamp expires_at
    }
    charging_sessions {
        bigint id PK
        string session_code UK
        bigint user_id FK
        bigint station_id FK "có thể trống"
        string station_code
        decimal kwh
        decimal kwh_deducted
        decimal kwh_excess "phần vượt"
        decimal remaining_after
    }
    charging_session_deductions {
        bigint id PK
        bigint charging_session_id FK
        bigint user_package_id FK
        decimal kwh
    }
    stations {
        bigint id PK
        string code UK
        string province
        decimal lat
        decimal lng
        decimal power_kw
        int available_ports
        string status "available, busy, maintenance"
    }
    junctions {
        bigint id PK
        string code UK
        decimal lat
        decimal lng
    }
    roads {
        bigint id PK
        string from_code "UK cùng to_code"
        string to_code
        decimal distance_km
        decimal avg_speed_kmh
    }
    trips {
        bigint id PK
        bigint user_id FK
        bigint vehicle_id FK
        bigint suggested_package_id FK
        boolean feasible
        string reason
        decimal total_charge_kwh
    }
    trip_stops {
        bigint id PK
        bigint trip_id FK
        bigint station_id FK
        int stop_order
        decimal charge_kwh
    }
```

`roads.from_code` và `roads.to_code` trỏ tới `stations.code` hoặc `junctions.code`. Một cột không thể có khóa ngoại tới hai bảng, nên seeder kiểm tra mã khi nạp.

## Điểm cần nhóm duyệt

| Điểm | Ai xem | Lý do |
| --- | --- | --- |
| Thêm bảng `charging_session_deductions` (mục 6 chưa có) | Cả nhóm | Biết phiên nào trừ vào gói nào, để đối soát |
| `users.role` nhận `customer` hoặc `admin` | Quân | Đăng nhập và trang quản trị cần cùng giá trị |
| Tên cột của 3 bảng bản đồ giống hệt CSV | Nhi, Sơn | Nạp thẳng, không phải đổi tên |
| Cột của `trips`, `trip_stops` | Ánh, Sơn | Phải đủ chỗ cho kết quả lập lịch trình |
| Thêm bảng `categories` | Quân, Tài | Thầy yêu cầu lọc theo danh mục, quản trị cần quản lý danh mục |
| 6 gói mẫu: 40, 70, 100, 150, 250, 600 kWh | Cả nhóm | Ba gói 40, 100, 250 theo wireframe của Tài, giá là giả định |
