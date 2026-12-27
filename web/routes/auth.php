<?php

/*
 * Đăng ký, đăng nhập, đăng xuất.
 * Được nạp từ web.php bằng: require __DIR__.'/auth.php';
 */

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

// Đã đăng nhập thì được chuyển về trang chủ.
Route::middleware('guest')->group(function () {
    Route::view('login', 'auth.login')->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.store');
    Route::view('register', 'auth.register')->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
