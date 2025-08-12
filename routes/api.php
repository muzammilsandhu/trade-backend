<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\FinancialController;
use App\Http\Controllers\PositionsController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\TradeController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\PayoutProfileController;

Route::post('register', [AuthController::class, 'register']);
Route::post('login',    [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::post('deposits', [DepositController::class, 'store']);
    Route::get('deposits/{reference}', [DepositController::class, 'show']);

    Route::get('financial', [FinancialController::class, 'index']); 
    Route::get('positions', [PositionsController::class, 'index']);
    Route::get('activity',  [ActivityController::class, 'index']);
    Route::post('trade',    [TradeController::class, 'store']); 

    Route::get('payout-profile', [PayoutProfileController::class, 'show']);
Route::put('payout-profile', [PayoutProfileController::class, 'upsert']);
});


// Stripe webhook must be public (Stripe cannot send auth)
// Add a signature check inside the controller.
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle']);