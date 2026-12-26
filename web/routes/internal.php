<?php

/*
 * Phần của Mai: API gói sạc, đơn hàng, và API nội bộ cho core.
 * Được nạp từ web.php bằng: require __DIR__.'/internal.php';
 */

use App\Http\Controllers\Order\ChargingSimulatorController;
use App\Http\Controllers\Order\InternalController;
use App\Http\Controllers\Order\OrderController;
use App\Http\Controllers\Order\PackageController;
use App\Http\Controllers\Order\VnpayController;
use App\Http\Middleware\ForceJson;
use App\Http\Middleware\VerifyInternalKey;
use Illuminate\Support\Facades\Route;

// 1. API cho core. Bỏ nhóm "web" vì core không có phiên đăng nhập và không có mã CSRF.
Route::prefix('api/internal')->withoutMiddleware('web')->middleware(ForceJson::class)->group(function () {
    Route::get('users/{id}/quota', [InternalController::class, 'quota'])
        ->whereNumber('id')->middleware(VerifyInternalKey::class.':quota');
    Route::post('charging-sessions', [InternalController::class, 'storeSession'])
        ->middleware(VerifyInternalKey::class.':sessions');
});

// 2. API gói sạc, ai cũng xem được.
Route::prefix('api')->middleware(ForceJson::class)->group(function () {
    Route::get('categories', [PackageController::class, 'categories']);
    Route::get('packages', [PackageController::class, 'index']);
    Route::get('packages/suggest', [PackageController::class, 'suggest']);
    Route::get('packages/{id}', [PackageController::class, 'show'])->whereNumber('id');

    // 3. API đơn hàng, cần đăng nhập.
    Route::middleware('auth')->group(function () {
        Route::get('orders', [OrderController::class, 'index']);
        Route::post('orders', [OrderController::class, 'store']);
        Route::get('orders/{order}', [OrderController::class, 'show']);
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);
        Route::post('orders/{order}/payments', [OrderController::class, 'pay']);
        Route::post('payments/{payment}/confirm', [OrderController::class, 'confirm']);
        Route::get('my/packages', [OrderController::class, 'myPackages']);
        Route::get('my/charging-sessions', [OrderController::class, 'mySessions']);
    });
});

// 4. Trang có nút "mô phỏng phiên sạc".
Route::middleware('auth')->group(function () {
    Route::get('demo/charging', [ChargingSimulatorController::class, 'show'])->name('charging.simulate');
    Route::post('demo/charging', [ChargingSimulatorController::class, 'store'])->name('charging.simulate.store');
});

// 5. VNPay sandbox. IPN do máy chủ VNPay gọi nên không có phiên đăng nhập; bảo vệ bằng chữ ký.
Route::post('orders/{order}/vnpay', [VnpayController::class, 'pay'])->middleware('auth')->name('vnpay.pay');
Route::get('payments/vnpay/return', [VnpayController::class, 'return'])->name('vnpay.return');
Route::get('payments/vnpay/ipn', [VnpayController::class, 'ipn'])->withoutMiddleware('web')->name('vnpay.ipn');
