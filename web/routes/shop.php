<?php

/*
 * Phần của Tài: các trang cửa hàng.
 * Được nạp từ web.php bằng: require __DIR__.'/shop.php';
 */

use App\Http\Controllers\Shop\PackageDetailController;
use Illuminate\Support\Facades\Route;

// Ai cũng xem được.
Route::get('packages/{id}', PackageDetailController::class)->whereNumber('id')->name('packages.show');
