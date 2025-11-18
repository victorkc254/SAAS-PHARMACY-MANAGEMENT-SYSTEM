<?php

namespace App\Http\Controllers;

use App\Models\Sales\Sale;
use App\Models\Inventory\Product;
use App\Models\CRM\Customer;
use App\Models\Accounting\Expense;
use App\Services\Inventory\StockService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {}

    public function index(Request $request)
    {
        $branchId = auth()->user()->branch_id;

        // Today's sales summary
        $todaySales = Sale::where('branch_id', $branchId)
            ->whereDate('sale_date', today())
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as count, SUM(total) as total, SUM(total - discount_amount) as net_total')
            ->first();

        // This month's sales
        $monthSales = Sale::where('branch_id', $branchId)
            ->whereMonth('sale_date', now()->month)
            ->whereYear('sale_date', now()->year)
            ->where('status', 'completed')
            ->sum('total');

        // Low stock products
        $lowStockProducts = $this->stockService->getLowStockProducts($branchId)->take(5);

        // Expiring products
        $expiringProducts = $this->stockService->getExpiringProducts($branchId, 30)->take(5);

        // Recent sales
        $recentSales = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->with(['customer', 'user'])
            ->latest()
            ->take(10)
            ->get();

        // Today's expenses
        $todayExpenses = Expense::where('branch_id', $branchId)
            ->whereDate('expense_date', today())
            ->sum('amount');

        // Counts
        $totalProducts = Product::active()->count();
        $totalCustomers = Customer::active()->count();

        // Sales chart data (last 7 days)
        $salesChart = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->whereBetween('sale_date', [now()->subDays(6), now()])
            ->selectRaw('DATE(sale_date) as date, SUM(total) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return view('dashboard', compact(
            'todaySales',
            'monthSales',
            'lowStockProducts',
            'expiringProducts',
            'recentSales',
            'todayExpenses',
            'totalProducts',
            'totalCustomers',
            'salesChart'
        ));
    }
}
