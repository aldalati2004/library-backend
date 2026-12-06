<?php

use App\Http\Controllers\Api\Admin\AdminAuthorController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Admin\AdminUserController;
use App\Http\Controllers\Api\Admin\AdminCategoryController;

Route::prefix('admin')
    ->name('admin.')
    ->middleware('auth:sanctum')
    ->group(function () {
        Route::get('users', [AdminUserController::class, 'index'])
            ->middleware('can:users.view')
            ->name('users.index');
        Route::get('users/{id}', [AdminUserController::class, 'show'])
            ->middleware('can:users.view')
            ->name('users.show');
        Route::post('users', [AdminUserController::class, 'store'])
            ->middleware('can:users.create')
            ->name('users.store');
        Route::put('users/{id}', [AdminUserController::class, 'update'])
            ->middleware('can:users.update')
            ->name('users.update');
        Route::delete('users/{id}', [AdminUserController::class, 'destroy'])
            ->middleware('can:users.delete')
            ->name('users.destroy');
        Route::post('users/{id}/restore', [AdminUserController::class, 'restore'])
            ->middleware('can:users.restore')
            ->name('users.restore');
        Route::post('users/{id}/reset-password', [AdminUserController::class, 'resetPassword'])
            ->middleware('can:users.reset-password')
            ->name('users.reset-password');




        Route::get('categories', [AdminCategoryController::class, 'index'])
            ->middleware('can:categories.view')
            ->name('categories.index');

        Route::get('categories/{id}', [AdminCategoryController::class, 'show'])
            ->middleware('can:categories.view')
            ->name('categories.show');

        Route::post('categories', [AdminCategoryController::class, 'store'])
            ->middleware('can:categories.create')
            ->name('categories.store');

        Route::put('categories/{id}', [AdminCategoryController::class, 'update'])
            ->middleware('can:categories.update')
            ->name('categories.update');

        Route::delete('categories/{id}', [AdminCategoryController::class, 'destroy'])
            ->middleware('can:categories.delete')
            ->name('categories.destroy');

        Route::post('categories/{id}/restore', [AdminCategoryController::class, 'restore'])
            ->middleware('can:categories.restore')
            ->name('categories.restore');

        // ==================== Authors ====================

        Route::get('authors', [AdminAuthorController::class, 'index'])
            ->middleware('can:authors.view')
            ->name('authors.index');

        Route::get('authors/{id}', [AdminAuthorController::class, 'show'])
            ->middleware('can:authors.view')
            ->name('authors.show');

        Route::post('authors', [AdminAuthorController::class, 'store'])
            ->middleware('can:authors.create')
            ->name('authors.store');

        Route::put('authors/{id}', [AdminAuthorController::class, 'update'])
            ->middleware('can:authors.update')
            ->name('authors.update');

        Route::delete('authors/{id}', [AdminAuthorController::class, 'destroy'])
            ->middleware('can:authors.delete')
            ->name('authors.destroy');

        Route::post('authors/{id}/restore', [AdminAuthorController::class, 'restore'])
            ->middleware('can:authors.restore')
            ->name('authors.restore');
    });
