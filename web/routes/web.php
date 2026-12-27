<?php

use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

require __DIR__.'/stations.php';

// Đăng ký, đăng nhập, đăng xuất
require __DIR__.'/auth.php';

// Gói sạc, đơn hàng, API cho core (Mai)
require __DIR__.'/internal.php';

// Các trang cửa hàng (Tài)
require __DIR__.'/shop.php';

Route::get('/account', function () {
    return view('account.index');
})->middleware('auth')->name('account');

Route::get('/admin', function () {
    return view('admin.index');
})->middleware(['auth', EnsureAdmin::class])->name('admin.dashboard');

require __DIR__.'/trips.php';
// Trang xem thử component dùng chung, chỉ có khi chạy local
if (app()->isLocal()) {
    Route::view('/ui', 'ui')->name('ui');
}
