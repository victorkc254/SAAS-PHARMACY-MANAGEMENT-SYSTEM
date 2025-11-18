<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\POS\POSController;
use App\Http\Controllers\Inventory\ProductController;
use App\Http\Controllers\Inventory\CategoryController;
use App\Http\Controllers\Inventory\BrandController;
use App\Http\Controllers\Inventory\StockController;
use App\Http\Controllers\Inventory\SupplierController;
use App\Http\Controllers\Inventory\PurchaseController;
use App\Http\Controllers\Sales\SaleController;
use App\Http\Controllers\Sales\QuotationController;
use App\Http\Controllers\CRM\CustomerController;
use App\Http\Controllers\Accounting\ExpenseController;
use App\Http\Controllers\Accounting\PaymentController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Settings\SettingsController;
use App\Http\Controllers\Settings\BranchController;
use App\Http\Controllers\Settings\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::get('/', function () {
    return redirect()->route('login');
});

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Protected routes
Route::middleware(['auth'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // POS
    Route::get('/pos', POSController::class)->name('pos');

    // Products & Inventory
    Route::resource('products', ProductController::class);
    Route::resource('categories', CategoryController::class);
    Route::resource('brands', BrandController::class);
    Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('/stock/low', [StockController::class, 'lowStock'])->name('stock.low');
    Route::get('/stock/expiring', [StockController::class, 'expiring'])->name('stock.expiring');
    Route::post('/stock/adjustment', [StockController::class, 'adjustment'])->name('stock.adjustment');
    Route::post('/stock/transfer', [StockController::class, 'transfer'])->name('stock.transfer');

    // Suppliers & Purchases
    Route::resource('suppliers', SupplierController::class);
    Route::resource('purchases', PurchaseController::class);
    Route::get('/purchase-orders', [PurchaseController::class, 'orders'])->name('purchase-orders.index');

    // Sales & Quotations
    Route::resource('sales', SaleController::class);
    Route::post('/sales/{sale}/payment', [SaleController::class, 'addPayment'])->name('sales.payment');
    Route::post('/sales/{sale}/return', [SaleController::class, 'returnSale'])->name('sales.return');
    Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
    Route::get('/sales/{sale}/print', [SaleController::class, 'print'])->name('sales.print');
    Route::resource('quotations', QuotationController::class);
    Route::post('/quotations/{quotation}/convert', [QuotationController::class, 'convert'])->name('quotations.convert');

    // Customers
    Route::resource('customers', CustomerController::class);
    Route::get('/customers/{customer}/statement', [CustomerController::class, 'statement'])->name('customers.statement');

    // Expenses & Accounting
    Route::resource('expenses', ExpenseController::class);
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');

    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
        Route::get('/inventory', [ReportController::class, 'inventory'])->name('inventory');
        Route::get('/purchases', [ReportController::class, 'purchases'])->name('purchases');
        Route::get('/expenses', [ReportController::class, 'expenses'])->name('expenses');
        Route::get('/profit-loss', [ReportController::class, 'profitLoss'])->name('profit-loss');
        Route::get('/customers', [ReportController::class, 'customers'])->name('customers');
        Route::get('/suppliers', [ReportController::class, 'suppliers'])->name('suppliers');

        // Export routes
        Route::get('/export/{type}', [ReportController::class, 'export'])->name('export');
    });

    // Settings
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::post('/general', [SettingsController::class, 'updateGeneral'])->name('general');
        Route::post('/receipt', [SettingsController::class, 'updateReceipt'])->name('receipt');
        Route::post('/tax', [SettingsController::class, 'updateTax'])->name('tax');

        // Branches
        Route::resource('branches', BranchController::class);

        // Users
        Route::resource('users', UserController::class);
        Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

        // Payment methods
        Route::get('/payment-methods', [SettingsController::class, 'paymentMethods'])->name('payment-methods');
        Route::post('/payment-methods', [SettingsController::class, 'storePaymentMethod'])->name('payment-methods.store');
    });
});
