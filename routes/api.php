<?php

use App\Http\Controllers\Api\EquipmentController;
use Illuminate\Support\Facades\Route;

// The web group decrypts auth cookies and enforces CSRF on state-changing requests.
Route::middleware('web')->group(function () {
    Route::middleware(['jwt.auth', 'throttle:api.read'])
        ->get('/equipments', [EquipmentController::class, 'index'])
        ->name('api.equipments.index');

    Route::middleware(['jwt.auth', 'role:admin', 'throttle:api.write'])->group(function () {
        Route::post('/equipments', [EquipmentController::class, 'store'])->name('api.equipments.store');
        Route::put('/equipments/{equipment}', [EquipmentController::class, 'update'])->name('api.equipments.update');
        Route::delete('/equipments/{equipment}', [EquipmentController::class, 'destroy'])->name('api.equipments.destroy');
    });
});
