<?php

use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\RegisterController;
use Illuminate\Support\Facades\Route;


Route::post('/register', [RegisterController::class, 'register'])
    ->name('auth.register');

Route::post('/login', [LoginController::class, 'login'])
    ->name('auth.login');
    
Route::post('/logout', [LogoutController::class, 'logout'])
    ->middleware('auth:sanctum')
    ->name('auth.logout');  