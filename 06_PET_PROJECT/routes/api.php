<?php

use App\Http\Controllers\PetController;
use Illuminate\Support\Facades\Route;

Route::middleware('llave.secreta')->group(function () {
    Route::get('/pets', [PetController::class, 'index']);
    Route::post('/pets', [PetController::class, 'store']);
});
