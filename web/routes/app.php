<?php

/*
 * API của App điện thoại (public/app). Đăng nhập bằng cookie phiên và mã CSRF, giống hệt web.
 * Được nạp từ web.php bằng: require __DIR__.'/app.php';
 */

use App\Http\Controllers\App\AccountController;
use App\Http\Controllers\App\ChargingController;
use App\Http\Controllers\App\ShopController;
use App\Http\Controllers\App\TripController;
use App\Http\Middleware\EnsureCustomer;
use App\Http\Middleware\ForceJson;
use App\Http\Middleware\FreshSession;
use Illuminate\Support\Facades\Route;

Route::prefix('api/app')->middleware([ForceJson::class, FreshSession::class])->group(function () {
    // Khách chưa đăng nhập cũng dùng được.
    Route::get('summary', [AccountController::class, 'summary']);
    Route::post('register', [AccountController::class, 'register'])->middleware('throttle:20,1');
    Route::post('login', [AccountController::class, 'login']);
    Route::get('stations', [ChargingController::class, 'stations']);
    Route::get('stations/{code}', [ChargingController::class, 'station'])->where('code', '[A-Za-z0-9_\-]{1,30}');
    Route::get('trip-options', [TripController::class, 'options']);
    Route::post('trips/plan', [TripController::class, 'plan'])->middleware('throttle:30,1');

    // VNPay đưa khách về đây khi thanh toán từ App. Bảo vệ bằng chữ ký, như đường dẫn của web.
    Route::get('vnpay/return', [ShopController::class, 'vnpayReturn'])->name('app.vnpay.return');

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AccountController::class, 'logout']);
        Route::get('vehicles', [AccountController::class, 'vehicles']);
        Route::post('vehicles', [AccountController::class, 'storeVehicle']);
        Route::put('vehicles/{vehicle}', [AccountController::class, 'updateVehicle'])->whereNumber('vehicle');
        Route::delete('vehicles/{vehicle}', [AccountController::class, 'destroyVehicle'])->whereNumber('vehicle');

        Route::get('charging-history', [ChargingController::class, 'history']);
        Route::get('charging-history/{id}', [ChargingController::class, 'historyItem'])->whereNumber('id');

        Route::get('trips', [TripController::class, 'index']);
        Route::get('trips/{trip}', [TripController::class, 'show'])->whereNumber('trip');
        Route::post('trips', [TripController::class, 'store']);
    });

    // Quản trị viên không mua gói và không sạc, theo bảng phân quyền.
    Route::middleware(['auth', EnsureCustomer::class])->group(function () {
        Route::get('cart', [ShopController::class, 'cart']);
        Route::post('cart', [ShopController::class, 'add']);
        Route::patch('cart/{id}', [ShopController::class, 'update'])->whereNumber('id');
        Route::delete('cart/stale', [ShopController::class, 'removeStale']);
        Route::delete('cart/{id}', [ShopController::class, 'remove'])->whereNumber('id');
        // block: bấm đúp thì yêu cầu thứ hai phải chờ, nên không tạo hai đơn.
        Route::post('checkout', [ShopController::class, 'checkout'])->block();
        Route::post('orders/{order}/pay', [ShopController::class, 'pay'])->block();

        Route::get('connectors/{code}/{no}', [ChargingController::class, 'connector'])
            ->where(['code' => '[A-Za-z0-9_\-]{1,30}', 'no' => '\d{1,2}']);
        Route::post('sessions', [ChargingController::class, 'start']);
        Route::get('sessions/{id}', [ChargingController::class, 'session'])->whereNumber('id');
        Route::post('sessions/{id}/stop', [ChargingController::class, 'stop'])->whereNumber('id');
    });
});
