<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\AuthController;

// Inicio de sesión: no requiere token.
Route::post('/login', [AuthController::class, 'login']);

// Las siguientes rutas necesitan un usuario autenticado.
Route::middleware('auth:sanctum')->group(function () {

    // Cerrar sesión.
    Route::post('/logout', [AuthController::class, 'logout']);

    // Solo los administradores pueden administrar proveedores.
    Route::middleware('can:manage-suppliers')->group(function () {
        Route::apiResource('suppliers', SupplierController::class);
    });

});