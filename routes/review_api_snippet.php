<?php

// ============================================
// Add to routes/api.php
// ============================================

use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Storefront\ReviewController;
use Illuminate\Support\Facades\Route;

// Public — anyone can read approved reviews
Route::get('/products/{product}/reviews', [ReviewController::class, 'index']);

// Authenticated customer — submit a review
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/products/{product}/reviews', [ReviewController::class, 'store']);
});

// Admin moderation — add inside the existing 'admin' prefixed group
Route::prefix('admin')->middleware(['auth:sanctum', 'role:catalog_manager|store_admin|super_admin'])->group(function () {
    Route::get('/reviews', [AdminReviewController::class, 'index']);
    Route::patch('/reviews/{review}/approve', [AdminReviewController::class, 'approve']);
    Route::patch('/reviews/{review}/reject', [AdminReviewController::class, 'reject']);
    Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy']);
});
