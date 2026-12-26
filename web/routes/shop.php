<?php

/*
 * Phần của Tài: các trang cửa hàng.
 * Được nạp từ web.php bằng: require __DIR__.'/shop.php';
 */

use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\MyPackagesController;
use App\Http\Controllers\Shop\PackageDetailController;
use App\Http\Controllers\Shop\PackageListController;
use App\Http\Controllers\Shop\PurchaseHistoryController;
use App\Http\Middleware\EnsureCustomer;
use Illuminate\Support\Facades\Route;

// Ai cũng xem được.
Route::get('packages', PackageListController::class)->name('packages.index');
Route::get('packages/{id}', PackageDetailController::class)->whereNumber('id')->name('packages.show');

// Cần đăng nhập bằng tài khoản khách hàng.
Route::middleware(['auth', EnsureCustomer::class])->group(function () {
    Route::get('cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('cart/{id}', [CartController::class, 'update'])->whereNumber('id')->name('cart.update');
    Route::delete('cart/{id}', [CartController::class, 'destroy'])->whereNumber('id')->name('cart.destroy');

    Route::get('my-packages', MyPackagesController::class)->name('my-packages');
    Route::get('purchase-history', PurchaseHistoryController::class)->name('purchase-history');
});
