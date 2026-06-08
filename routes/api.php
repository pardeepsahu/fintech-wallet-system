<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\WithdrawalController;
use App\Http\Controllers\Api\Admin\WithdrawalController as AdminWithdrawalController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\ProductController;

Route::middleware(['apiKey'])->group(function () {
    
    Route::prefix('auth')->middleware('throttle:auth')->group(function () {

        Route::post('register', [AuthController::class, 'register']);

        Route::post('login', [AuthController::class, 'login']);
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::get('/products', [ProductController::class, 'index']);

        Route::prefix('wallet')->group(function () {

            Route::get('/', [WalletController::class, 'show']);

            Route::post('/topup', [WalletController::class, 'topup'])->middleware('idempotency');

            Route::post('/withdrawal', [WithdrawalController::class, 'withdrawal'])->middleware('idempotency');

            Route::get('/ledgers', [WalletController::class, 'ledgers']);
        });

        Route::post('/orders', [OrderController::class, 'store'])->middleware('idempotency');

        Route::get('/orders/{order}', [OrderController::class, 'show']);

        //Admin routes
        Route::prefix('admin')->middleware(['admin'])->group(function () {

            Route::get('/withdrawals', [AdminWithdrawalController::class, 'index']);

            Route::post('/withdrawal/{withdrawal}/approve', [AdminWithdrawalController::class, 'approve']);

            Route::post('/withdrawal/{withdrawal}/reject', [AdminWithdrawalController::class, 'reject']);

            Route::get('/reports/dashboard', [DashboardController::class, 'dashboard']);
        });
    });
});