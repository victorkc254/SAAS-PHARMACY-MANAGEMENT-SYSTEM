<?php

namespace App\Services\Sales;

use App\Models\Sales\Sale;
use App\Models\Sales\SaleItem;
use App\Models\Inventory\Stock;
use App\Models\CRM\Customer;
use App\Services\Inventory\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class SaleService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    public function createSale(array $data, Collection $items): Sale
    {
        return DB::transaction(function () use ($data, $items) {
            $sale = Sale::create([
                'branch_id' => $data['branch_id'],
                'customer_id' => $data['customer_id'] ?? null,
                'user_id' => $data['user_id'],
                'price_group_id' => $data['price_group_id'] ?? null,
                'status' => $data['status'] ?? 'completed',
                'payment_status' => 'unpaid',
                'discount_type' => $data['discount_type'] ?? 'fixed',
                'discount_type_value' => $data['discount_value'] ?? 0,
                'notes' => $data['notes'] ?? null,
                'staff_notes' => $data['staff_notes'] ?? null,
                'is_pos' => $data['is_pos'] ?? true,
                'sale_date' => $data['sale_date'] ?? now(),
            ]);

            foreach ($items as $item) {
                $saleItem = $sale->items()->create([
                    'product_id' => $item['product_id'],
                    'variation_id' => $item['variation_id'] ?? null,
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'cost_price' => $item['cost_price'],
                    'discount_amount' => $item['discount_amount'] ?? 0,
                    'tax_amount' => $item['tax_amount'] ?? 0,
                    'subtotal' => $item['quantity'] * $item['unit_price'],
                    'total' => ($item['quantity'] * $item['unit_price']) - ($item['discount_amount'] ?? 0) + ($item['tax_amount'] ?? 0),
                    'batch_number' => $item['batch_number'] ?? null,
                    'expiry_date' => $item['expiry_date'] ?? null,
                ]);

                // Deduct stock
                if ($sale->status === 'completed') {
                    $this->stockService->decreaseStock(
                        $data['branch_id'],
                        $item['product_id'],
                        $item['quantity'],
                        'sale',
                        $sale->id,
                        $data['user_id'],
                        $item['variation_id'] ?? null
                    );
                }
            }

            $sale->refresh();
            $sale->calculateTotals();
            $sale->save();

            // Update customer loyalty points
            if ($sale->customer_id && $sale->status === 'completed') {
                $this->updateCustomerLoyalty($sale);
            }

            return $sale;
        });
    }

    public function addPayment(Sale $sale, array $paymentData): void
    {
        $payment = $sale->payments()->create([
            'reference' => \App\Models\Accounting\Payment::generateReference(),
            'branch_id' => $sale->branch_id,
            'payment_for' => 'sale',
            'payable_type' => Sale::class,
            'payable_id' => $sale->id,
            'payment_method_id' => $paymentData['payment_method_id'],
            'amount' => $paymentData['amount'],
            'transaction_id' => $paymentData['transaction_id'] ?? null,
            'notes' => $paymentData['notes'] ?? null,
            'status' => 'completed',
            'user_id' => $paymentData['user_id'],
            'payment_date' => now(),
        ]);

        $sale->increment('paid_amount', $paymentData['amount']);
        $sale->calculateTotals();
        $sale->save();
    }

    public function parkSale(Sale $sale): Sale
    {
        $sale->update(['is_parked' => true, 'status' => 'draft']);
        return $sale;
    }

    public function unparkSale(Sale $sale): Sale
    {
        $sale->update(['is_parked' => false]);
        return $sale;
    }

    public function voidSale(Sale $sale, int $userId): Sale
    {
        return DB::transaction(function () use ($sale, $userId) {
            // Return stock
            foreach ($sale->items as $item) {
                $this->stockService->increaseStock(
                    $sale->branch_id,
                    $item->product_id,
                    $item->quantity,
                    'sale_void',
                    $sale->id,
                    $userId,
                    $item->variation_id
                );
            }

            $sale->update(['status' => 'cancelled']);

            return $sale;
        });
    }

    protected function updateCustomerLoyalty(Sale $sale): void
    {
        $loyaltyProgram = \App\Models\CRM\LoyaltyProgram::where('is_active', true)->first();

        if ($loyaltyProgram) {
            $points = floor($sale->total / $loyaltyProgram->points_per_amount);
            if ($points > 0) {
                $sale->customer->addLoyaltyPoints($points, Sale::class, $sale->id);
            }
        }
    }

    public function getDailySales(int $branchId, ?string $date = null): Collection
    {
        $date = $date ? \Carbon\Carbon::parse($date) : today();

        return Sale::where('branch_id', $branchId)
            ->whereDate('sale_date', $date)
            ->where('status', 'completed')
            ->with(['items', 'user', 'customer'])
            ->get();
    }

    public function getSalesSummary(int $branchId, ?string $startDate = null, ?string $endDate = null): array
    {
        $query = Sale::where('branch_id', $branchId)->where('status', 'completed');

        if ($startDate) {
            $query->whereDate('sale_date', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('sale_date', '<=', $endDate);
        }

        $sales = $query->get();

        return [
            'total_sales' => $sales->count(),
            'total_revenue' => $sales->sum('total'),
            'total_discount' => $sales->sum('discount_amount'),
            'total_tax' => $sales->sum('tax_amount'),
            'average_sale' => $sales->avg('total') ?? 0,
        ];
    }
}
