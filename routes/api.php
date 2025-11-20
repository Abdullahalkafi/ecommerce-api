<?php

// routes/api.php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\InventoryController;

// API V1 Routes
Route::prefix('v1')->group(function () {
    
    // Public Authentication Routes
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::post('logout', [AuthController::class, 'logout']);
    });

    // Protected Routes
    Route::middleware(['jwt.auth'])->group(function () {
        
        // Auth User
        Route::get('auth/me', [AuthController::class, 'me']);

        // Products (Public read, Vendor/Admin write)
        Route::get('products', [ProductController::class, 'index']);
        Route::get('products/search', [ProductController::class, 'search']);
        Route::get('products/{id}', [ProductController::class, 'show']);
        
        Route::middleware(['role:admin,vendor'])->group(function () {
            Route::post('products', [ProductController::class, 'store']);
            Route::put('products/{id}', [ProductController::class, 'update']);
            Route::delete('products/{id}', [ProductController::class, 'destroy']);
            Route::post('products/bulk-import', [ProductController::class, 'bulkImport']);
        });

        // Inventory (Vendor/Admin only)
        Route::middleware(['role:admin,vendor'])->group(function () {
            Route::get('inventory/{variantId}', [InventoryController::class, 'show']);
            Route::put('inventory/{variantId}', [InventoryController::class, 'update']);
        });

        // Orders
        Route::get('orders', [OrderController::class, 'index']);
        Route::post('orders', [OrderController::class, 'store']);
        Route::get('orders/{id}', [OrderController::class, 'show']);
        Route::get('orders/{id}/invoice', [OrderController::class, 'invoice']);
        Route::delete('orders/{id}', [OrderController::class, 'cancel']);
        
        // Order status (Admin/Vendor only)
        Route::middleware(['role:admin,vendor'])->group(function () {
            Route::put('orders/{id}/status', [OrderController::class, 'updateStatus']);
        });
    });
});