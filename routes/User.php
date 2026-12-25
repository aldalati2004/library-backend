<?php

use App\Http\Controllers\Api\User\UserLoanController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')
    ->name('user.')
    ->group(function () {

        // Profile

        // Books

        // Categories

        // Authors

        // Favorites

        // Loans
        Route::prefix('loans')->name('loans.')->group(function () {

            Route::get('/', [UserLoanController::class, 'index'])
                ->middleware('can:loans.view-own')
                ->name('index');

            Route::post('/', [UserLoanController::class, 'store'])
                ->middleware('can:loans.create')
                ->name('store');

            Route::get('/{id}', [UserLoanController::class, 'show'])
                ->whereNumber('id')
                ->middleware('can:loans.view-own')
                ->name('show');

            Route::patch('/{id}/receive', [UserLoanController::class, 'receive'])
                ->whereNumber('id')
                ->middleware('can:loans.mark-received-own')
                ->name('receive');
        });

        // Payments

        // Notifications

        // Reports

    });
