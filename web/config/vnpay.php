<?php

return [
    // Đăng ký tài khoản sandbox tại https://pay.vnpaytest.vn/dev-registration để nhận hai giá trị này.
    'tmn_code' => env('VNPAY_TMN_CODE'),
    'hash_secret' => env('VNPAY_HASH_SECRET'),
    'url' => env('VNPAY_URL', 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html'),

    // Bình thường chỉ IPN được cập nhật đơn. Máy cá nhân không có địa chỉ công khai nên
    // VNPay không gọi IPN tới được; bật cờ này để cập nhật từ Return URL khi demo local.
    'confirm_on_return' => env('VNPAY_CONFIRM_ON_RETURN', false),
];
