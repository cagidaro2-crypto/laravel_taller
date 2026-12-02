<?php

use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Cliente\CitaController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/cliente')->middleware('cache.headers:no_store')->group(function () {
    Route::get('sesion', fn () => response()->json(['csrf' => csrf_token()]));
    Route::post('login', [ClienteController::class, 'login'])->middleware('throttle:6,1');
    Route::middleware('auth')->group(function () {
        Route::post('logout', [ClienteController::class, 'logout']);
        Route::middleware(['role:Cliente', \App\Http\Middleware\ClienteActivo::class])->group(function () {
            Route::get('panel', [ClienteController::class, 'panel']);
            Route::post('citas', [CitaController::class, 'store']);
        });
    });
});
