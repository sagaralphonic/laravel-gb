<?php

// ============================================
// Add this INSIDE the existing 'admin' prefixed
// group in routes/api.php (the one from the
// Order controllers phase, with role middleware)
// ============================================

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\InventoryBatchController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\WarehouseController;
use Illuminate\Support\Facades\Route;

// Categories (FR-17)
Route::apiResource('categories', CategoryController::class);

// Products (FR-16) + nested variants
Route::apiResource('products', ProductController::class);
Route::post('/products/{product}/variants', [ProductVariantController::class, 'store']);
Route::patch('/products/{product}/variants/{variant}', [ProductVariantController::class, 'update']);
Route::delete('/products/{product}/variants/{variant}', [ProductVariantController::class, 'destroy']);

// Warehouses + Inventory Batches (FR-18)
Route::apiResource('warehouses', WarehouseController::class)->only(['index', 'store', 'update']);
Route::get('/inventory-batches', [InventoryBatchController::class, 'index']);
Route::post('/inventory-batches', [InventoryBatchController::class, 'store']);
Route::get('/inventory-batches/{inventoryBatch}', [InventoryBatchController::class, 'show']);
Route::patch('/inventory-batches/{inventoryBatch}/health', [InventoryBatchController::class, 'updateHealth']);
