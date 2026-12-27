#!/bin/sh
# Chạy mỗi lần container khởi động. Cấu hình và CSDL nằm trong /data (volume),
# nên tắt container rồi bật lại vẫn còn dữ liệu.
set -e

DATA_DIR="${DATA_DIR:-/data}"
APP_DIR="${APP_DIR:-/app}"
mkdir -p "$DATA_DIR"
cd "$APP_DIR"

if [ ! -f "$DATA_DIR/.env" ]; then
    echo "Lần chạy đầu: tạo cấu hình và khóa bí mật"
    quota_key=$(php -r 'echo bin2hex(random_bytes(24));')
    sessions_key=$(php -r 'echo bin2hex(random_bytes(24));')
    sed -e 's/\r$//' \
        -e "s|^INTERNAL_QUOTA_KEY=.*|INTERNAL_QUOTA_KEY=$quota_key|" \
        -e "s|^INTERNAL_SESSIONS_KEY=.*|INTERNAL_SESSIONS_KEY=$sessions_key|" \
        -e "s|^# *DB_DATABASE=.*|DB_DATABASE=$DATA_DIR/database.sqlite|" \
        .env.example > "$DATA_DIR/.env"
fi
ln -sf "$DATA_DIR/.env" .env
grep -q '^APP_KEY=base64' "$DATA_DIR/.env" || php artisan key:generate --force

# Đánh dấu sau khi nạp xong: nếu lần đầu bị ngắt giữa chừng thì lần sau làm lại từ đầu.
if [ ! -f "$DATA_DIR/.seeded" ]; then
    rm -f "$DATA_DIR/database.sqlite"
    touch "$DATA_DIR/database.sqlite"
    php artisan migrate --force --seed
    touch "$DATA_DIR/.seeded"
else
    php artisan migrate --force
fi

echo "Web đã sẵn sàng: http://localhost:${WEB_PORT:-8000}"
exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
