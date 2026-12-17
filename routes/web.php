<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\EquipmentPageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/equipments');
Route::view('/login', 'auth.login')->name('login');
Route::get('/equipments', function (Request $request) {
    return view('equipments.index', ['user' => $request->user()]);
})->middleware('jwt.auth')->name('equipments.index');
Route::get('/equipments/create', [EquipmentPageController::class, 'create'])
    ->middleware(['jwt.auth', 'role:admin'])
    ->name('equipments.create');
Route::get('/equipments/{equipment}/edit', [EquipmentPageController::class, 'edit'])
    ->middleware(['jwt.auth', 'role:admin'])
    ->name('equipments.edit');

Route::prefix('api/auth')->name('api.auth.')->group(function () {
    Route::get('/csrf-cookie', [AuthController::class, 'csrfCookie'])->name('csrf-cookie');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth.login')->name('login');
    Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('throttle:auth.refresh')->name('refresh');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('throttle:auth.refresh')->name('logout');
});
