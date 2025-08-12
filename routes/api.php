<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\StripeWebhookController;

Route::post('register', [AuthController::class, 'register']);
Route::post('login',    [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::post('deposits', [DepositController::class, 'store']);
    Route::get('deposits/{reference}', [DepositController::class, 'show']);
});


// Stripe webhook must be public (Stripe cannot send auth)
// Add a signature check inside the controller.
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle']);