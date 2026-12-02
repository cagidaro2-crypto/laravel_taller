<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\PasswordController;

// Auth
Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');

// Login simple para testing
Route::get('/login-simple', fn() => view('auth.login-simple'))->name('login.simple');
Route::match(['get', 'post'], '/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/register', [RegisterController::class, 'showRegister'])->name('register');
Route::post('/register', [RegisterController::class, 'register'])->name('register.post');

// Cambio de contraseña (solo autenticados)
Route::middleware('auth')->group(function () {
    Route::get('/cambiar-contrasena', [PasswordController::class, 'showChangeForm'])->name('password.change');
    Route::post('/cambiar-contrasena', [PasswordController::class, 'changePassword'])->name('password.update');
});

// Recuperación de contraseña (sin autenticación)
Route::middleware('guest')->group(function () {
    Route::get('/recuperar-contrasena', [PasswordController::class, 'showForgotForm'])->name('password.forgot');
    Route::post('/recuperar-contrasena', [PasswordController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-contrasena/{id}/{token}', [PasswordController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/reset-contrasena', [PasswordController::class, 'resetPassword'])->name('password.reset');
});

Route::get('/', fn() => view('index'))->name('inicio');

require __DIR__.'/admin.php';
require __DIR__.'/tecnico.php';
require __DIR__.'/cliente.php';
require __DIR__.'/cliente_movil.php';
