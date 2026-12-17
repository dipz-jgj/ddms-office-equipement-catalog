<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('api/auth')->name('api.auth.')->group(function () {
    Route::get('/csrf-cookie', [AuthController::class, 'csrfCookie'])->name('csrf-cookie');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth.login')->name('login');
    Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('throttle:auth.refresh')->name('refresh');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('throttle:auth.refresh')->name('logout');
});
