<?php

/*
 * Phần của Mai: API gói sạc.
 * Được nạp từ web.php bằng: require __DIR__.'/internal.php';
 */

use App\Http\Controllers\Order\PackageController;
use App\Http\Middleware\ForceJson;
use Illuminate\Support\Facades\Route;

// API gói sạc, ai cũng xem được.
Route::prefix('api')->middleware(ForceJson::class)->group(function () {
    Route::get('packages', [PackageController::class, 'index']);
    Route::get('packages/suggest', [PackageController::class, 'suggest']);
    Route::get('packages/{id}', [PackageController::class, 'show'])->whereNumber('id');
});
