<?php

use Illuminate\Support\Facades\Route;

Route::get('/trip-planner', function () {
    return view('trip-planner');
})->name('trip-planner');