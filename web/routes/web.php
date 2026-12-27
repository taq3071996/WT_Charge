<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

require __DIR__.'/stations.php';
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');

// Gói sạc, đơn hàng, API cho core (Mai)
require __DIR__.'/internal.php';

// Các trang cửa hàng (Tài)
require __DIR__.'/shop.php';

Route::get('/account', function () {
    return view('account.index');
})->name('account');

Route::get('/admin', function () {
    return view('admin.index');
})->name('admin.dashboard');

require __DIR__.'/trips.php';
// Trang xem thử component dùng chung, chỉ có khi chạy local
if (app()->isLocal()) {
    Route::view('/ui', 'ui')->name('ui');
}
