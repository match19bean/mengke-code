<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function (): array {
    return ['ok' => true];
});

// auth
Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/socialRegister', [AuthController::class, 'socialRegister'])->name('socialRegister');
Route::post('/login', [AuthController::class, 'login'])->name('login');
