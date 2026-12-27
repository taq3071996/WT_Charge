# Bước 1: PHP 8.4 và thư viện Laravel. Image này đã có sẵn pdo_sqlite.
FROM php:8.4-cli-alpine AS base
WORKDIR /app
RUN apk add --no-cache git unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# Cài thư viện trước khi chép code: sửa code thì lần build sau không phải tải lại.
COPY web/composer.json web/composer.lock ./
RUN composer install --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

# Bước 2: build CSS và JavaScript
FROM node:22-alpine AS assets
WORKDIR /app
COPY web/package*.json ./
RUN npm install --no-audit --no-fund
COPY web/ ./
# Tailwind quét cả giao diện phân trang nằm trong thư viện Laravel.
COPY --from=base /app/vendor ./vendor
RUN npm run build

# Bước 3: ghép lại
FROM base
COPY web/ ./
COPY --from=assets /app/public/build ./public/build
COPY docker/start.sh /usr/local/bin/start-web

# sed: bỏ ký tự xuống dòng kiểu Windows, nếu không Linux không chạy được file này.
RUN sed -i 's/\r$//' /usr/local/bin/start-web \
    && chmod +x /usr/local/bin/start-web \
    && mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && composer dump-autoload --optimize

EXPOSE 8000
CMD ["start-web"]
