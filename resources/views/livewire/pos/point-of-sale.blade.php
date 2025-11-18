<div class="h-full flex" x-data="{ showQuickSearch: false }">
    <!-- Left Panel - Products -->
    <div class="flex-1 flex flex-col bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700">
        <!-- Search Bar -->
        <div class="p-4 border-b border-gray-200 dark:border-gray-700">
            <div class="relative">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    wire:keydown.enter="addByBarcode($event.target.value)"
                    placeholder="Search by name, SKU, or scan barcode..."
                    class="w-full pl-10 pr-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                    autofocus
                >
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center">
                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Categories -->
        <div class="px-4 py-2 border-b border-gray-200 dark:border-gray-700 overflow-x-auto">
            <div class="flex space-x-2">
                <button
                    wire:click="$set('selectedCategory', null)"
                    class="px-3 py-1.5 text-sm rounded-full whitespace-nowrap {{ !$selectedCategory ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' }}"
                >
                    All
                </button>
                @foreach($categories as $category)
                    <button
                        wire:click="$set('selectedCategory', {{ $category->id }})"
                        class="px-3 py-1.5 text-sm rounded-full whitespace-nowrap {{ $selectedCategory == $category->id ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' }}"
                    >
                        {{ $category->name }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Products Grid -->
        <div class="flex-1 overflow-y-auto p-4">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                @forelse($products as $product)
                    <button
                        wire:click="addToCart({{ $product->id }})"
                        class="flex flex-col p-3 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600 hover:border-indigo-500 hover:shadow-md transition-all text-left"
                    >
                        @if($product->image)
                            <img src="{{ Storage::url($product->image) }}" alt="{{ $product->name }}" class="w-full h-20 object-cover rounded mb-2">
                        @else
                            <div class="w-full h-20 bg-gray-200 dark:bg-gray-600 rounded mb-2 flex items-center justify-center">
                                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                            </div>
                        @endif
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-100 line-clamp-2">{{ $product->name }}</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $product->sku }}</span>
                        <span class="text-sm font-bold text-indigo-600 dark:text-indigo-400 mt-1">
                            {{ number_format($product->selling_price, 2) }}
                        </span>
                        @php $stock = $product->stocks->first()?->quantity ?? 0; @endphp
                        <span class="text-xs {{ $stock > 0 ? 'text-green-600' : 'text-red-600' }}">
                            Stock: {{ $stock }}
                        </span>
                    </button>
                @empty
                    <div class="col-span-full text-center py-10 text-gray-500 dark:text-gray-400">
                        No products found
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Right Panel - Cart -->
    <div class="w-96 flex flex-col bg-gray-50 dark:bg-gray-900">
        <!-- Customer Selection -->
        <div class="p-4 border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
            @if($selectedCustomer)
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $selectedCustomer->name }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $selectedCustomer->phone }}</p>
                    </div>
                    <button wire:click="clearCustomer" class="text-red-500 hover:text-red-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @else
                <button class="w-full text-left text-sm text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400">
                    + Add Customer
                </button>
            @endif
        </div>

        <!-- Cart Items -->
        <div class="flex-1 overflow-y-auto">
            @forelse($cartItems as $index => $item)
                <div class="p-3 border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                    <div class="flex justify-between items-start mb-2">
                        <div class="flex-1 pr-2">
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100 line-clamp-1">{{ $item['product_name'] }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ number_format($item['unit_price'], 2) }}</p>
                        </div>
                        <button wire:click="removeFromCart({{ $index }})" class="text-red-500 hover:text-red-700">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </button>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <button
                                wire:click="updateQuantity({{ $index }}, {{ $item['quantity'] - 1 }})"
                                class="w-7 h-7 flex items-center justify-center bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600"
                            >
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                                </svg>
                            </button>
                            <input
                                type="number"
                                wire:change="updateQuantity({{ $index }}, $event.target.value)"
                                value="{{ $item['quantity'] }}"
                                class="w-12 text-center text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100"
                                min="1"
                            >
                            <button
                                wire:click="updateQuantity({{ $index }}, {{ $item['quantity'] + 1 }})"
                                class="w-7 h-7 flex items-center justify-center bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600"
                            >
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                </svg>
                            </button>
                        </div>
                        <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                            {{ number_format($item['total'], 2) }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="flex flex-col items-center justify-center h-full text-gray-500 dark:text-gray-400">
                    <svg class="w-16 h-16 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <p class="text-sm">Cart is empty</p>
                </div>
            @endforelse
        </div>

        <!-- Totals & Actions -->
        <div class="bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700">
            <!-- Discount -->
            <div class="p-3 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center space-x-2">
                    <select
                        wire:model.live="discountType"
                        class="text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100"
                    >
                        <option value="fixed">Fixed</option>
                        <option value="percentage">%</option>
                    </select>
                    <input
                        type="number"
                        wire:model.live="discountValue"
                        placeholder="Discount"
                        class="flex-1 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 px-2 py-1"
                        min="0"
                        step="0.01"
                    >
                </div>
            </div>

            <!-- Summary -->
            <div class="p-3 space-y-2 text-sm">
                <div class="flex justify-between text-gray-600 dark:text-gray-400">
                    <span>Subtotal</span>
                    <span>{{ number_format($subtotal, 2) }}</span>
                </div>
                @if($discountAmount > 0)
                    <div class="flex justify-between text-red-600">
                        <span>Discount</span>
                        <span>-{{ number_format($discountAmount, 2) }}</span>
                    </div>
                @endif
                @if($taxAmount > 0)
                    <div class="flex justify-between text-gray-600 dark:text-gray-400">
                        <span>Tax</span>
                        <span>{{ number_format($taxAmount, 2) }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-lg font-bold text-gray-900 dark:text-gray-100 pt-2 border-t border-gray-200 dark:border-gray-700">
                    <span>Total</span>
                    <span>{{ number_format($total, 2) }}</span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="p-3 space-y-2">
                <div class="grid grid-cols-2 gap-2">
                    <button
                        wire:click="parkSale"
                        class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
                    >
                        Park Sale
                    </button>
                    <button
                        wire:click="$set('showParkedSales', true)"
                        class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors relative"
                    >
                        Parked
                        @if($parkedSales->count() > 0)
                            <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center">
                                {{ $parkedSales->count() }}
                            </span>
                        @endif
                    </button>
                </div>
                <button
                    wire:click="clearCart"
                    class="w-full px-4 py-2 text-sm font-medium text-red-600 bg-red-50 dark:bg-red-900/20 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/40 transition-colors"
                >
                    Clear Cart
                </button>
                <button
                    wire:click="openPaymentModal"
                    class="w-full px-4 py-3 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                    {{ $cartItems->isEmpty() ? 'disabled' : '' }}
                >
                    Pay {{ number_format($total, 2) }}
                </button>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    @if($showPaymentModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="$set('showPaymentModal', false)"></div>

                <div class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="px-4 pt-5 pb-4 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Complete Payment</h3>

                        <div class="space-y-4">
                            <div class="text-center py-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                <p class="text-sm text-gray-500 dark:text-gray-400">Amount Due</p>
                                <p class="text-3xl font-bold text-gray-900 dark:text-gray-100">{{ number_format($total, 2) }}</p>
                            </div>

                            <!-- Payment Methods -->
                            <div class="grid grid-cols-2 gap-2">
                                @foreach($paymentMethods as $method)
                                    <button
                                        wire:click="addPayment({{ $method->id }}, {{ $this->remainingAmount > 0 ? $this->remainingAmount : $total }})"
                                        class="px-4 py-3 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
                                    >
                                        {{ $method->name }}
                                    </button>
                                @endforeach
                            </div>

                            <!-- Added Payments -->
                            @if(count($payments) > 0)
                                <div class="border border-gray-200 dark:border-gray-700 rounded-lg divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach($payments as $index => $payment)
                                        <div class="flex items-center justify-between p-3">
                                            <div>
                                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $payment['method_name'] }}</p>
                                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ number_format($payment['amount'], 2) }}</p>
                                            </div>
                                            <button wire:click="removePayment({{ $index }})" class="text-red-500 hover:text-red-700">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if($this->changeAmount > 0)
                                <div class="text-center py-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                                    <p class="text-sm text-green-600 dark:text-green-400">Change</p>
                                    <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ number_format($this->changeAmount, 2) }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button
                            wire:click="completeSale"
                            class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50"
                            {{ $this->remainingAmount > 0 ? 'disabled' : '' }}
                        >
                            Complete Sale
                        </button>
                        <button
                            wire:click="$set('showPaymentModal', false)"
                            class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-800 text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm"
                        >
                            Cancel
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Parked Sales Modal -->
    @if($showParkedSales)
        <div class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="$set('showParkedSales', false)"></div>

                <div class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                    <div class="px-4 pt-5 pb-4 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Parked Sales</h3>

                        <div class="space-y-2 max-h-96 overflow-y-auto">
                            @forelse($parkedSales as $sale)
                                <button
                                    wire:click="retrieveParkedSale({{ $sale->id }})"
                                    class="w-full text-left p-3 bg-gray-50 dark:bg-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-600"
                                >
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $sale->invoice_number }}</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $sale->customer?->name ?? 'Walk-in' }}</p>
                                            <p class="text-xs text-gray-400 dark:text-gray-500">{{ $sale->items->count() }} items</p>
                                        </div>
                                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ number_format($sale->total, 2) }}</p>
                                    </div>
                                </button>
                            @empty
                                <p class="text-center text-gray-500 dark:text-gray-400 py-4">No parked sales</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-gray-50 dark:bg-gray-700 px-4 py-3">
                        <button
                            wire:click="$set('showParkedSales', false)"
                            class="w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-800 text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
