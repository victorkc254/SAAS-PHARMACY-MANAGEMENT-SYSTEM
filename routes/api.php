<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\ReportController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::get('/user', function (Request $request) {
        return $request->user()->load('branch');
    });
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);

    // Products
    Route::apiResource('products', ProductController::class);
    Route::get('/products/search/{query}', [ProductController::class, 'search']);
    Route::get('/products/barcode/{barcode}', [ProductController::class, 'findByBarcode']);
    Route::get('/products/low-stock', [ProductController::class, 'lowStock']);
    Route::get('/products/expiring', [ProductController::class, 'expiring']);

    // Stock
    Route::get('/stock', [StockController::class, 'index']);
    Route::post('/stock/adjustment', [StockController::class, 'adjustment']);
    Route::post('/stock/transfer', [StockController::class, 'transfer']);
    Route::get('/stock/movements', [StockController::class, 'movements']);

    // Sales
    Route::apiResource('sales', SaleController::class);
    Route::post('/sales/{sale}/payment', [SaleController::class, 'addPayment']);
    Route::post('/sales/{sale}/void', [SaleController::class, 'void']);
    Route::get('/sales/today/summary', [SaleController::class, 'todaySummary']);

    // Customers
    Route::apiResource('customers', CustomerController::class);
    Route::get('/customers/{customer}/purchases', [CustomerController::class, 'purchases']);
    Route::get('/customers/{customer}/statement', [CustomerController::class, 'statement']);

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('/sales', [ReportController::class, 'sales']);
        Route::get('/inventory', [ReportController::class, 'inventory']);
        Route::get('/expenses', [ReportController::class, 'expenses']);
        Route::get('/profit-loss', [ReportController::class, 'profitLoss']);
        Route::get('/dashboard', [ReportController::class, 'dashboard']);
    });
});
