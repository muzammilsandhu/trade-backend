<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserAdminController;
use App\Http\Controllers\WithdrawalController;

Route::post('register', [AuthController::class, 'register']);
Route::post('login',    [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('withdrawals', [WithdrawalController::class, 'index']);
    Route::post('withdrawals', [WithdrawalController::class, 'store']);
    Route::get('withdrawals/{id}', [WithdrawalController::class, 'show']);

    Route::middleware('admin')->group(function () {
        Route::get('admin/users', [UserAdminController::class, 'index']);
        Route::patch('admin/users/{id}/toggle-active', [UserAdminController::class, 'toggleActive']);
        Route::patch('admin/users/{id}/balance', [UserAdminController::class, 'updateBalance']);
        Route::patch('admin/users/{id}/credit-score', [UserAdminController::class, 'updateCreditScore']);
        Route::get('admin/users/by-role/{role}', [UserAdminController::class, 'getUsersByRole']);
     
    });
});
