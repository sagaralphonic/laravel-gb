<?php

// ============================================
// Add to routes/api.php
// ============================================

use App\Http\Controllers\Storefront\PaymentController;
use App\Http\Controllers\Webhooks\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

// --- Authenticated customer ---
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/orders/{order}/payment/initiate', [PaymentController::class, 'initiate']);
    Route::post('/orders/{order}/payment/confirm', [PaymentController::class, 'confirm']);
});

// --- Public webhook (gateway calls this directly, no auth) ---
Route::post('/webhooks/razorpay', [PaymentWebhookController::class, 'razorpay']);
