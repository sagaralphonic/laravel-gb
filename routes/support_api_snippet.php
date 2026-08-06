<?php

// ============================================
// Add to routes/api.php
// ============================================

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\SupportTicketController as AdminSupportTicketController;
use App\Http\Controllers\Storefront\SupportTicketController;
use Illuminate\Support\Facades\Route;

// --- Storefront (authenticated customer) ---
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/support-tickets', [SupportTicketController::class, 'index']);
    Route::post('/support-tickets', [SupportTicketController::class, 'store']);
    Route::get('/support-tickets/{ticket}', [SupportTicketController::class, 'show']);
    Route::post('/support-tickets/{ticket}/reply', [SupportTicketController::class, 'reply']);
});

// --- Admin — add inside the existing 'admin' prefixed group ---
Route::prefix('admin')
    ->middleware(['auth:sanctum', 'role:customer_support_agent|store_admin|super_admin'])
    ->group(function () {
        Route::get('/customers', [CustomerController::class, 'index']);
        Route::get('/customers/{customer}', [CustomerController::class, 'show']);
        Route::patch('/customers/{customer}/toggle-active', [CustomerController::class, 'toggleActive']);

        Route::get('/support-tickets', [AdminSupportTicketController::class, 'index']);
        Route::get('/support-tickets/{ticket}', [AdminSupportTicketController::class, 'show']);
        Route::patch('/support-tickets/{ticket}/assign', [AdminSupportTicketController::class, 'assign']);
        Route::post('/support-tickets/{ticket}/reply', [AdminSupportTicketController::class, 'reply']);
        Route::patch('/support-tickets/{ticket}/resolve', [AdminSupportTicketController::class, 'resolve']);
    });
