<?php

return [
    // Đặt "*" khi web chạy sau tunnel hoặc proxy HTTPS, để Laravel tạo đúng link https và biết đúng IP khách.
    // Chỉ dùng "*" khi cổng của web không mở thẳng ra ngoài (docker-compose.yml chỉ mở ở 127.0.0.1).
    'proxies' => env('TRUSTED_PROXIES'),
];
