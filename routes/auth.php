<?php

use App\Http\Controllers\Api\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\Auth\ResetPasswordController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [RegisterController::class, 'register'])
    ->middleware('throttle:20,1,register:')
    ->name('auth.register');

Route::post('/login', [LoginController::class, 'login'])
    ->middleware('throttle:login')
    ->name('auth.login');

Route::post('/logout', [LogoutController::class, 'logout'])
    ->middleware('auth:sanctum')
    ->name('auth.logout');

Route::post('/forgot-password', [
    ForgotPasswordController::class,
    'forgotPassword',
])->middleware('throttle:5,1,forgot:')
    ->name('auth.forgot-password');

Route::post('/reset-password', [
    ResetPasswordController::class,
    'resetPassword',
])->middleware('throttle:10,1,reset:')
    ->name('auth.reset-password');
