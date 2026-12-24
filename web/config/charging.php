<?php

return [
    // Mỗi API nội bộ có khóa riêng. Để trống thì API từ chối mọi lời gọi.
    'internal_keys' => [
        'quota' => env('INTERNAL_QUOTA_KEY'),
        'sessions' => env('INTERNAL_SESSIONS_KEY'),
    ],

    // Cổng thanh toán thử nghiệm: người dùng tự bấm "thành công". Tắt khi chạy thật.
    'test_payment_enabled' => env('TEST_PAYMENT_ENABLED', false),

    // Nút "mô phỏng phiên sạc", dùng khi core chưa sẵn sàng.
    'simulator_enabled' => env('CHARGING_SIMULATOR_ENABLED', false),
];
