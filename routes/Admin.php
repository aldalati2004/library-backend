<?php

use App\Http\Controllers\Api\Admin\AdminAuthorController;
use App\Http\Controllers\Api\Admin\AdminBookController;
use App\Http\Controllers\Api\Admin\AdminBookImageController;
use App\Http\Controllers\Api\Admin\AdminCategoryController;
use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\AdminLoanController;
use App\Http\Controllers\Api\Admin\AdminPaymentController;
use App\Http\Controllers\Api\Admin\AdminReportController;
use App\Http\Controllers\Api\Admin\AdminUserController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware('auth:sanctum')
    ->group(function () {
        Route::get('users', [AdminUserController::class, 'index'])
            ->middleware('can:users.view')
            ->name('users.index');
        Route::get('users/{id}', [AdminUserController::class, 'show'])
            ->whereNumber('id')
            ->middleware('can:users.view')
            ->name('users.show');
        Route::post('users', [AdminUserController::class, 'store'])
            ->middleware('can:users.create')
            ->name('users.store');
        Route::put('users/{id}', [AdminUserController::class, 'update'])
            ->whereNumber('id')
            ->middleware('can:users.update')
            ->name('users.update');
        Route::delete('users/{id}', [AdminUserController::class, 'destroy'])
            ->whereNumber('id')
            ->middleware('can:users.delete')
            ->name('users.destroy');
        Route::post('users/{id}/restore', [AdminUserController::class, 'restore'])
            ->whereNumber('id')
            ->middleware('can:users.restore')
            ->name('users.restore');
        Route::post('users/{id}/reset-password', [AdminUserController::class, 'resetPassword'])
            ->whereNumber('id')
            ->middleware('can:users.reset-password')
            ->name('users.reset-password');

        // ==================== Categories ====================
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

        // ==================== Books ====================

        Route::get('books', [AdminBookController::class, 'index'])
            ->middleware('can:books.view')
            ->name('books.index');

        Route::get('books/{id}', [AdminBookController::class, 'show'])
            ->middleware('can:books.view')
            ->name('books.show');

        Route::post('books', [AdminBookController::class, 'store'])
            ->middleware('can:books.create')
            ->name('books.store');

        Route::put('books/{id}', [AdminBookController::class, 'update'])
            ->middleware('can:books.update')
            ->name('books.update');

        Route::delete('books/{id}', [AdminBookController::class, 'destroy'])
            ->middleware('can:books.delete')
            ->name('books.destroy');

        Route::post('books/{id}/restore', [AdminBookController::class, 'restore'])
            ->middleware('can:books.restore')
            ->name('books.restore');

        Route::prefix('loans')->name('loans.')->group(function () {

            Route::get('/', [AdminLoanController::class, 'index'])
                ->middleware('can:loans.view')
                ->name('index');

            Route::get('/{id}', [AdminLoanController::class, 'show'])
                ->middleware('can:loans.view')
                ->name('show');

            Route::patch('/{id}/send', [AdminLoanController::class, 'send'])
                ->middleware('can:loans.send')
                ->name('send');

            Route::patch('/{id}/receive', [AdminLoanController::class, 'receive'])
                ->middleware('can:loans.mark-received')
                ->name('receive');

            Route::patch('/{id}/return', [AdminLoanController::class, 'returnLoan'])
                ->middleware('can:loans.return')
                ->name('return');

            Route::patch('/{id}/payment', [AdminLoanController::class, 'updatePayment'])
                ->middleware('can:payments.update-status')
                ->name('payment');
        });
        Route::get('dashboard', [AdminDashboardController::class, 'index'])
            ->middleware('can:dashboard.view')
            ->name('dashboard.index');

        Route::prefix('payments')->name('payments.')->group(function () {

            Route::get('/', [AdminPaymentController::class, 'index'])
                ->middleware('can:payments.view')
                ->name('index');

            Route::get('/statistics', [AdminPaymentController::class, 'statistics'])
                ->middleware('can:payments.view')
                ->name('statistics');

            Route::get('/{id}', [AdminPaymentController::class, 'show'])
                ->whereNumber('id')
                ->middleware('can:payments.view')
                ->name('show');
        });

        Route::prefix('books/{bookId}/images')
            ->name('books.images.')
            ->group(function () {

                Route::post('/', [AdminBookImageController::class, 'store'])
                    ->whereNumber('bookId')
                    ->middleware('can:books.update')
                    ->name('store');

                Route::patch('/{imageId}', [AdminBookImageController::class, 'update'])
                    ->whereNumber('bookId')
                    ->whereNumber('imageId')
                    ->middleware('can:books.update')
                    ->name('update');

                Route::delete('/{imageId}', [AdminBookImageController::class, 'destroy'])
                    ->whereNumber('bookId')
                    ->whereNumber('imageId')
                    ->middleware('can:books.update')
                    ->name('destroy');
            });

        Route::get('reports', [AdminReportController::class, 'index'])
            ->middleware('can:reports.view')
            ->name('reports.index');
    });
