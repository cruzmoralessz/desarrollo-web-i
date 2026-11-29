<?php

use App\Http\Controllers\ImportController;
use Illuminate\Support\Facades\Route;

Route::post('/imports', [ImportController::class, 'store']);
Route::get('/imports/{uuid}', [ImportController::class, 'show']);
Route::post('/imports/{uuid}/retry', [ImportController::class, 'retry']);
Route::get('/imports/{uuid}/rejected', [ImportController::class, 'rejected']);
Route::get('/imports/{uuid}/notifications', [ImportController::class, 'notifications']);
