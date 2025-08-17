<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\FinancialController;
use App\Http\Controllers\PositionsController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\TradeController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserAdminController;

Route::post('register', [AuthController::class, 'register']);
Route::post('login',    [AuthController::class, 'login']);

Route::post('/webhooks/safepay', [TransactionController::class, 'webhook']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::post('deposits', [DepositController::class, 'store']);
    Route::get('deposits/{reference}', [DepositController::class, 'show']);

    Route::get('financial', [FinancialController::class, 'index']); 
    Route::get('positions', [PositionsController::class, 'index']);
    Route::get('activity',  [ActivityController::class, 'index']);

    Route::post('/checkout/safepay', [TransactionController::class, 'create']);
    Route::get('/transactions/{reference}', [TransactionController::class, 'show']);


    Route::middleware('admin')->group(function () {
        Route::get('admin/users', [UserAdminController::class, 'index']);
        Route::patch('admin/users/{id}/toggle-active', [UserAdminController::class, 'toggleActive']);
    });
});
