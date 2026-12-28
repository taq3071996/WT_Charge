#!/bin/sh
# Chạy Core trong Docker. Khóa đọc thẳng từ cấu hình của web, nên không phải chép tay.
set -e

read_key() { grep "^$1=" /data/.env | cut -d= -f2- | tr -d '\r'; }

if [ ! -f /data/.seeded ]; then
    echo "Chưa có dữ liệu web. Hãy chạy web trước: docker compose up -d --build --wait"
    exit 1
fi
export WTC_INTERNAL_QUOTA_KEY="$(read_key INTERNAL_QUOTA_KEY)"
export WTC_INTERNAL_SESSIONS_KEY="$(read_key INTERNAL_SESSIONS_KEY)"
exec python3 -u server.py
