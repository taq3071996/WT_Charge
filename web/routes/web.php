<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');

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
