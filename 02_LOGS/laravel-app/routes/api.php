<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MonitoringController;
use Illuminate\Support\Facades\Route;

// Rutas de autenticación
Route::prefix('auth')->group(function () {

    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {

        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/me', [AuthController::class, 'me']);

    });

});

Route::middleware(['auth:sanctum', 'admin'])
    ->prefix('monitoring')
    ->group(function () {
        Route::get('/logs', [MonitoringController::class, 'index']);
        Route::get('/statistics', [MonitoringController::class, 'statistics']);
        Route::get('/alerts', [MonitoringController::class, 'alerts']);
    });
