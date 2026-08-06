<?php

// ============================================
// Add this to routes/api.php
// ============================================

use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\OrderController;
use Illuminate\Support\Facades\Route;

// --- Storefront (authenticated customers) ---
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/checkout', [CheckoutController::class, 'store']);

    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::post('/orders/{order}/return', [OrderController::class, 'requestReturn']);
});

// --- Admin (staff only) ---
Route::middleware(['auth:sanctum', 'role:store_admin|customer_support_agent|super_admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/orders', [AdminOrderController::class, 'index']);
        Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus']);
        Route::patch('/orders/{order}/resolve-return', [AdminOrderController::class, 'resolveReturn']);
    });
