<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Sales\Sale;
use App\Models\Sales\SaleItem;
use App\Models\Inventory\Product;
use App\Models\Inventory\Stock;
use App\Models\Inventory\Purchase;
use App\Models\Accounting\Expense;
use App\Models\CRM\Customer;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index');
    }

    public function sales(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $sales = Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->where('status', 'completed')
            ->with(['customer', 'user', 'items'])
            ->latest('sale_date')
            ->paginate(50);

        $summary = Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->where('status', 'completed')
            ->selectRaw('
                COUNT(*) as total_sales,
                SUM(total) as total_revenue,
                SUM(discount_amount) as total_discount,
                SUM(tax_amount) as total_tax,
                AVG(total) as average_sale
            ')
            ->first();

        // Top products
        $topProducts = SaleItem::whereHas('sale', function ($q) use ($branchId, $startDate, $endDate) {
            $q->where('branch_id', $branchId)
                ->whereBetween('sale_date', [$startDate, $endDate])
                ->where('status', 'completed');
        })
            ->selectRaw('product_id, product_name, SUM(quantity) as total_qty, SUM(total) as total_sales')
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('total_sales')
            ->limit(10)
            ->get();

        // Sales by user
        $salesByUser = Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->where('status', 'completed')
            ->selectRaw('user_id, COUNT(*) as count, SUM(total) as total')
            ->groupBy('user_id')
            ->with('user')
            ->get();

        return view('reports.sales', compact('sales', 'summary', 'topProducts', 'salesByUser', 'startDate', 'endDate'));
    }

    public function inventory(Request $request)
    {
        $branchId = auth()->user()->branch_id;

        $stocks = Stock::where('branch_id', $branchId)
            ->with(['product.category', 'product.brand'])
            ->get();

        $totalValue = $stocks->sum(function ($stock) {
            return $stock->quantity * ($stock->product->cost_price ?? 0);
        });

        $lowStock = $stocks->filter(function ($stock) {
            return $stock->product && $stock->quantity <= $stock->product->alert_quantity;
        });

        return view('reports.inventory', compact('stocks', 'totalValue', 'lowStock'));
    }

    public function purchases(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $purchases = Purchase::where('branch_id', $branchId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->with(['supplier', 'items'])
            ->latest('purchase_date')
            ->paginate(50);

        $summary = Purchase::where('branch_id', $branchId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->selectRaw('COUNT(*) as total_purchases, SUM(total) as total_amount, SUM(paid_amount) as total_paid')
            ->first();

        return view('reports.purchases', compact('purchases', 'summary', 'startDate', 'endDate'));
    }

    public function expenses(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $expenses = Expense::where('branch_id', $branchId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->with('category')
            ->latest('expense_date')
            ->paginate(50);

        $byCategory = Expense::where('branch_id', $branchId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->selectRaw('expense_category_id, SUM(amount) as total')
            ->groupBy('expense_category_id')
            ->with('category')
            ->get();

        $totalExpenses = Expense::where('branch_id', $branchId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->sum('amount');

        return view('reports.expenses', compact('expenses', 'byCategory', 'totalExpenses', 'startDate', 'endDate'));
    }

    public function profitLoss(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        // Revenue
        $revenue = Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->where('status', 'completed')
            ->sum('total');

        // Cost of goods sold
        $cogs = SaleItem::whereHas('sale', function ($q) use ($branchId, $startDate, $endDate) {
            $q->where('branch_id', $branchId)
                ->whereBetween('sale_date', [$startDate, $endDate])
                ->where('status', 'completed');
        })->selectRaw('SUM(cost_price * quantity) as total')->value('total') ?? 0;

        // Gross profit
        $grossProfit = $revenue - $cogs;

        // Expenses
        $expenses = Expense::where('branch_id', $branchId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->sum('amount');

        // Net profit
        $netProfit = $grossProfit - $expenses;

        // Gross margin
        $grossMargin = $revenue > 0 ? ($grossProfit / $revenue) * 100 : 0;

        return view('reports.profit-loss', compact(
            'revenue', 'cogs', 'grossProfit', 'expenses', 'netProfit', 'grossMargin', 'startDate', 'endDate'
        ));
    }

    public function customers(Request $request)
    {
        $customers = Customer::withCount('sales')
            ->withSum('sales', 'total')
            ->orderByDesc('sales_sum_total')
            ->paginate(50);

        return view('reports.customers', compact('customers'));
    }

    public function suppliers(Request $request)
    {
        $suppliers = \App\Models\Inventory\Supplier::withCount('purchases')
            ->withSum('purchases', 'total')
            ->orderByDesc('purchases_sum_total')
            ->paginate(50);

        return view('reports.suppliers', compact('suppliers'));
    }

    public function export(Request $request, string $type)
    {
        $branchId = auth()->user()->branch_id;
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');
        $format = $request->format ?? 'pdf';

        // Generate report data based on type
        $data = match($type) {
            'sales' => $this->getSalesReportData($branchId, $startDate, $endDate),
            'inventory' => $this->getInventoryReportData($branchId),
            'expenses' => $this->getExpensesReportData($branchId, $startDate, $endDate),
            default => [],
        };

        if ($format === 'pdf') {
            $pdf = Pdf::loadView("reports.exports.{$type}", $data);
            return $pdf->download("{$type}-report-{$startDate}-to-{$endDate}.pdf");
        }

        // Excel export would be implemented here
        return back()->with('error', 'Export format not supported');
    }

    protected function getSalesReportData($branchId, $startDate, $endDate): array
    {
        $sales = Sale::where('branch_id', $branchId)
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->where('status', 'completed')
            ->with(['customer', 'items'])
            ->get();

        return compact('sales', 'startDate', 'endDate');
    }

    protected function getInventoryReportData($branchId): array
    {
        $stocks = Stock::where('branch_id', $branchId)
            ->with(['product.category'])
            ->get();

        return compact('stocks');
    }

    protected function getExpensesReportData($branchId, $startDate, $endDate): array
    {
        $expenses = Expense::where('branch_id', $branchId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->with('category')
            ->get();

        return compact('expenses', 'startDate', 'endDate');
    }
}
