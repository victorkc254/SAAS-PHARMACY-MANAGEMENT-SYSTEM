<?php

namespace App\Livewire\POS;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Sales\Sale;
use App\Models\CRM\Customer;
use App\Models\Inventory\Product;
use App\Models\Accounting\PaymentMethod;
use App\Services\Sales\SaleService;
use Illuminate\Support\Collection;

class PointOfSale extends Component
{
    // Cart items
    public Collection $cartItems;

    // Search and filters
    public string $search = '';
    public ?int $selectedCategory = null;

    // Customer
    public ?int $customerId = null;
    public ?Customer $selectedCustomer = null;

    // Discount
    public string $discountType = 'fixed';
    public float $discountValue = 0;

    // Payment modal
    public bool $showPaymentModal = false;
    public array $payments = [];
    public float $tenderedAmount = 0;

    // Notes
    public string $notes = '';
    public string $staffNotes = '';

    // Totals
    public float $subtotal = 0;
    public float $taxAmount = 0;
    public float $discountAmount = 0;
    public float $total = 0;

    // Parked sales
    public bool $showParkedSales = false;
    public Collection $parkedSales;

    protected SaleService $saleService;

    public function boot(SaleService $saleService)
    {
        $this->saleService = $saleService;
    }

    public function mount()
    {
        $this->cartItems = collect();
        $this->parkedSales = collect();
        $this->loadParkedSales();
    }

    public function getProductsProperty()
    {
        $query = Product::active()->with(['category', 'stocks' => function ($q) {
            $q->where('branch_id', auth()->user()->branch_id);
        }]);

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('sku', 'like', "%{$this->search}%")
                    ->orWhere('barcode', 'like', "%{$this->search}%");
            });
        }

        if ($this->selectedCategory) {
            $query->where('category_id', $this->selectedCategory);
        }

        return $query->limit(50)->get();
    }

    public function getPaymentMethodsProperty()
    {
        return PaymentMethod::active()->get();
    }

    public function getCategoriesProperty()
    {
        return \App\Models\Inventory\Category::active()->parents()->get();
    }

    public function addToCart(int $productId)
    {
        $product = Product::find($productId);

        if (!$product) {
            $this->dispatch('notify', type: 'error', message: 'Product not found');
            return;
        }

        $existingIndex = $this->cartItems->search(fn ($item) => $item['product_id'] === $productId);

        if ($existingIndex !== false) {
            $this->cartItems[$existingIndex]['quantity']++;
            $this->cartItems[$existingIndex]['total'] = $this->calculateItemTotal($this->cartItems[$existingIndex]);
        } else {
            $this->cartItems->push([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'sku' => $product->sku,
                'quantity' => 1,
                'unit_price' => $product->selling_price,
                'cost_price' => $product->cost_price,
                'discount_amount' => 0,
                'tax_amount' => $this->calculateItemTax($product->selling_price, $product->tax_rate),
                'tax_rate' => $product->tax_rate,
                'total' => $product->selling_price,
            ]);
        }

        $this->calculateTotals();
        $this->dispatch('item-added');
    }

    public function addByBarcode(string $barcode)
    {
        $product = Product::where('barcode', $barcode)
            ->orWhereHas('barcodes', fn ($q) => $q->where('barcode', $barcode))
            ->first();

        if ($product) {
            $this->addToCart($product->id);
            $this->search = '';
        } else {
            $this->dispatch('notify', type: 'error', message: 'Product not found');
        }
    }

    public function updateQuantity(int $index, float $quantity)
    {
        if ($quantity <= 0) {
            $this->removeFromCart($index);
            return;
        }

        $this->cartItems[$index]['quantity'] = $quantity;
        $this->cartItems[$index]['total'] = $this->calculateItemTotal($this->cartItems[$index]);
        $this->calculateTotals();
    }

    public function updateItemDiscount(int $index, float $discount)
    {
        $this->cartItems[$index]['discount_amount'] = $discount;
        $this->cartItems[$index]['total'] = $this->calculateItemTotal($this->cartItems[$index]);
        $this->calculateTotals();
    }

    public function updateItemPrice(int $index, float $price)
    {
        $this->cartItems[$index]['unit_price'] = $price;
        $this->cartItems[$index]['tax_amount'] = $this->calculateItemTax($price, $this->cartItems[$index]['tax_rate'] ?? 0);
        $this->cartItems[$index]['total'] = $this->calculateItemTotal($this->cartItems[$index]);
        $this->calculateTotals();
    }

    public function removeFromCart(int $index)
    {
        $this->cartItems->forget($index);
        $this->cartItems = $this->cartItems->values();
        $this->calculateTotals();
    }

    public function clearCart()
    {
        $this->cartItems = collect();
        $this->customerId = null;
        $this->selectedCustomer = null;
        $this->discountType = 'fixed';
        $this->discountValue = 0;
        $this->notes = '';
        $this->staffNotes = '';
        $this->calculateTotals();
    }

    public function selectCustomer(int $customerId)
    {
        $this->customerId = $customerId;
        $this->selectedCustomer = Customer::find($customerId);

        // Apply customer group discount if applicable
        if ($this->selectedCustomer?->group) {
            $this->discountType = 'percentage';
            $this->discountValue = $this->selectedCustomer->group->discount_percent;
            $this->calculateTotals();
        }
    }

    public function clearCustomer()
    {
        $this->customerId = null;
        $this->selectedCustomer = null;
    }

    protected function calculateItemTotal(array $item): float
    {
        return ($item['quantity'] * $item['unit_price']) - $item['discount_amount'] + ($item['tax_amount'] ?? 0);
    }

    protected function calculateItemTax(float $price, ?float $taxRate): float
    {
        if (!$taxRate) return 0;
        return round($price * ($taxRate / 100), 2);
    }

    protected function calculateTotals()
    {
        $this->subtotal = $this->cartItems->sum(fn ($item) => $item['quantity'] * $item['unit_price']);
        $this->taxAmount = $this->cartItems->sum('tax_amount');

        if ($this->discountType === 'percentage') {
            $this->discountAmount = round($this->subtotal * ($this->discountValue / 100), 2);
        } else {
            $this->discountAmount = $this->discountValue;
        }

        $this->total = $this->subtotal + $this->taxAmount - $this->discountAmount;
    }

    public function updatedDiscountType()
    {
        $this->calculateTotals();
    }

    public function updatedDiscountValue()
    {
        $this->calculateTotals();
    }

    public function openPaymentModal()
    {
        if ($this->cartItems->isEmpty()) {
            $this->dispatch('notify', type: 'error', message: 'Cart is empty');
            return;
        }

        $this->tenderedAmount = $this->total;
        $this->payments = [];
        $this->showPaymentModal = true;
    }

    public function addPayment(int $paymentMethodId, float $amount)
    {
        $method = PaymentMethod::find($paymentMethodId);
        $this->payments[] = [
            'payment_method_id' => $paymentMethodId,
            'method_name' => $method->name,
            'amount' => $amount,
        ];
    }

    public function removePayment(int $index)
    {
        unset($this->payments[$index]);
        $this->payments = array_values($this->payments);
    }

    public function completeSale()
    {
        $totalPayment = collect($this->payments)->sum('amount');

        if ($totalPayment < $this->total) {
            $this->dispatch('notify', type: 'error', message: 'Insufficient payment amount');
            return;
        }

        try {
            $sale = $this->saleService->createSale([
                'branch_id' => auth()->user()->branch_id,
                'customer_id' => $this->customerId,
                'user_id' => auth()->id(),
                'discount_type' => $this->discountType,
                'discount_value' => $this->discountValue,
                'notes' => $this->notes,
                'staff_notes' => $this->staffNotes,
                'is_pos' => true,
            ], $this->cartItems);

            // Add payments
            foreach ($this->payments as $payment) {
                $this->saleService->addPayment($sale, [
                    'payment_method_id' => $payment['payment_method_id'],
                    'amount' => $payment['amount'],
                    'user_id' => auth()->id(),
                ]);
            }

            $this->clearCart();
            $this->showPaymentModal = false;

            $this->dispatch('notify', type: 'success', message: 'Sale completed successfully');
            $this->dispatch('sale-completed', saleId: $sale->id);

        } catch (\Exception $e) {
            $this->dispatch('notify', type: 'error', message: 'Error completing sale: ' . $e->getMessage());
        }
    }

    public function parkSale()
    {
        if ($this->cartItems->isEmpty()) {
            $this->dispatch('notify', type: 'error', message: 'Cart is empty');
            return;
        }

        try {
            $sale = $this->saleService->createSale([
                'branch_id' => auth()->user()->branch_id,
                'customer_id' => $this->customerId,
                'user_id' => auth()->id(),
                'discount_type' => $this->discountType,
                'discount_value' => $this->discountValue,
                'notes' => $this->notes,
                'staff_notes' => $this->staffNotes,
                'is_pos' => true,
                'status' => 'draft',
            ], $this->cartItems);

            $this->saleService->parkSale($sale);

            $this->clearCart();
            $this->loadParkedSales();

            $this->dispatch('notify', type: 'success', message: 'Sale parked successfully');

        } catch (\Exception $e) {
            $this->dispatch('notify', type: 'error', message: 'Error parking sale: ' . $e->getMessage());
        }
    }

    public function loadParkedSales()
    {
        $this->parkedSales = Sale::where('branch_id', auth()->user()->branch_id)
            ->where('is_parked', true)
            ->with(['customer', 'items'])
            ->latest()
            ->get();
    }

    public function retrieveParkedSale(int $saleId)
    {
        $sale = Sale::with('items')->find($saleId);

        if (!$sale) return;

        $this->customerId = $sale->customer_id;
        $this->selectedCustomer = $sale->customer;
        $this->discountType = $sale->discount_type;
        $this->discountValue = $sale->discount_type_value;
        $this->notes = $sale->notes ?? '';
        $this->staffNotes = $sale->staff_notes ?? '';

        $this->cartItems = collect($sale->items->map(fn ($item) => [
            'product_id' => $item->product_id,
            'product_name' => $item->product_name,
            'sku' => $item->product->sku ?? '',
            'quantity' => $item->quantity,
            'unit_price' => $item->unit_price,
            'cost_price' => $item->cost_price,
            'discount_amount' => $item->discount_amount,
            'tax_amount' => $item->tax_amount,
            'tax_rate' => $item->product->tax_rate ?? 0,
            'total' => $item->total,
        ])->toArray());

        $this->calculateTotals();
        $this->showParkedSales = false;

        // Delete the parked sale
        $sale->delete();
        $this->loadParkedSales();

        $this->dispatch('notify', type: 'success', message: 'Sale retrieved successfully');
    }

    public function getChangeAmountProperty(): float
    {
        $totalPayment = collect($this->payments)->sum('amount');
        return max(0, $totalPayment - $this->total);
    }

    public function getRemainingAmountProperty(): float
    {
        $totalPayment = collect($this->payments)->sum('amount');
        return max(0, $this->total - $totalPayment);
    }

    public function render()
    {
        return view('livewire.pos.point-of-sale', [
            'products' => $this->products,
            'categories' => $this->categories,
            'paymentMethods' => $this->paymentMethods,
        ])->layout('layouts.pos');
    }
}
