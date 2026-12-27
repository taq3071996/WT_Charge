# Chạy web bằng Docker

Người phụ trách: Nguyễn Thị Xuân Mai. Máy chỉ cần **Git** và **Docker Desktop**, không phải cài PHP, Composer hay Node.js.

## Chạy

Mở Docker Desktop, chờ **Engine running**, rồi chạy ở thư mục gốc `WT_Charge`:

```bash
git checkout main
git pull
docker compose up -d --build --wait
```

Lần đầu mất vài phút để tải. Xong thì mở http://localhost:8000. App điện thoại ở http://localhost:8000/app/, trang điều khiển trụ ở http://localhost:8100 (xem [app.md](app.md)). Các lần sau chỉ cần `docker compose up -d --wait`, mất vài giây.

## Các lệnh hay dùng

| Việc | Lệnh |
| --- | --- |
| Tắt, giữ dữ liệu | `docker compose down` |
| Vừa `git pull` code mới | `docker compose up -d --build --wait` |
| Tạo lại dữ liệu demo từ đầu | `docker compose exec web php artisan migrate:fresh --seed` |
| Làm lại sạch từ đầu, **xóa cả dữ liệu và cấu hình** | `docker compose down -v`, rồi chạy lại lệnh ở mục trên |
| Chạy thử luồng mua gói và sạc | `docker compose exec web php artisan demo:flow` |
| Chạy test | `docker compose exec web php artisan test` |
| Xem lỗi | `docker compose logs web` (hoặc `core`) |
| Xem hai khóa nối với core (Core trong Docker tự đọc) | `docker compose exec web grep INTERNAL_ /data/.env` |

Tài khoản demo: `admin`, `an`, `binh`, `chi`, `dung` + `@wtcharge.test`, mật khẩu `demo12345`.

## Trước buổi báo cáo

1. Mỗi người chạy lệnh ở mục "Chạy" **ít nhất một lần khi có mạng**, để máy tải đủ.
2. Mở sẵn Docker Desktop và web trước khi vào phòng họp.
3. Muốn sửa code khi thầy yêu cầu: sửa file rồi chạy `docker compose up -d --build --wait`.

## Lỗi hay gặp

| Lỗi | Cách sửa |
| --- | --- |
| `Cannot connect to the Docker daemon` hoặc `dockerDesktopLinuxEngine` | Chưa mở Docker Desktop |
| `port is already allocated` | Đang có `php artisan serve` chạy, hãy tắt đi. Hoặc trong PowerShell: `$env:WEB_PORT=8001`, chạy lại, mở http://localhost:8001. Cổng 8100 bị chiếm thì đặt `CORE_PORT` |
| Docker Desktop báo thiếu WSL | Mở PowerShell bằng quyền quản trị, chạy `wsl --install --no-distribution`, khởi động lại máy |
| Sửa code mà web không đổi | Thiếu `--build` |

## Cách hoạt động

- `docker/Dockerfile`: bước 1 dùng Node.js để build CSS, bước 2 dùng PHP 8.4 chạy Laravel.
- `docker/start.sh`: lần đầu tự tạo `.env`, khóa bí mật, CSDL SQLite và dữ liệu demo.
- Volume `web_data` giữ CSDL và `.env`. Hai thứ này không nằm trong image và không lên GitHub.
- `php artisan serve` phù hợp để demo trên máy cá nhân. Khi đưa lên Internet nên dùng Nginx và PHP-FPM.
