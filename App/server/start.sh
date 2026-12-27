#!/bin/sh
# Chạy trong container của App. Dùng chung cấu hình và CSDL với web qua volume /data.
set -e

if [ ! -f /data/.seeded ]; then
    echo "Chưa có dữ liệu web. Hãy chạy web trước: docker compose up -d --build --wait"
    exit 1
fi
ln -sf /data/.env /app/.env

echo "App đã sẵn sàng: http://localhost:${APP_PORT:-8200}"
exec php -S 0.0.0.0:8200 -t /pwa/public /pwa/server/index.php
