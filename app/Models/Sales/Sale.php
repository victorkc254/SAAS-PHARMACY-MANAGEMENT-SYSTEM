<?php

namespace App\Models\Sales;

use App\Models\User;
use App\Models\Core\Branch;
use App\Models\CRM\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Sale extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'branch_id',
        'customer_id',
        'user_id',
        'price_group_id',
        'status',
        'payment_status',
        'subtotal',
        'discount_type_value',
        'discount_type',
        'discount_amount',
        'tax_amount',
        'total',
        'paid_amount',
        'change_amount',
        'due_amount',
        'notes',
        'staff_notes',
        'is_pos',
        'is_parked',
        'sale_date',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_type_value' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'is_pos' => 'boolean',
        'is_parked' => 'boolean',
        'sale_date' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($sale) {
            if (!$sale->invoice_number) {
                $sale->invoice_number = static::generateInvoiceNumber($sale->branch_id);
            }
        });
    }

    public static function generateInvoiceNumber($branchId): string
    {
        $prefix = 'INV';
        $date = now()->format('Ymd');
        $count = static::where('branch_id', $branchId)
            ->whereDate('created_at', today())
            ->count() + 1;

        return sprintf('%s-%s-%04d', $prefix, $date, $count);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function priceGroup(): BelongsTo
    {
        return $this->belongsTo(PriceGroup::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(\App\Models\Accounting\Payment::class, 'payable_id')
            ->where('payable_type', self::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isPartiallyPaid(): bool
    {
        return $this->payment_status === 'partial';
    }

    public function calculateTotals(): void
    {
        $subtotal = $this->items->sum('subtotal');
        $taxAmount = $this->items->sum('tax_amount');

        $discountAmount = $this->discount_type === 'percentage'
            ? ($subtotal * $this->discount_type_value / 100)
            : $this->discount_type_value;

        $this->subtotal = $subtotal;
        $this->tax_amount = $taxAmount;
        $this->discount_amount = $discountAmount;
        $this->total = $subtotal + $taxAmount - $discountAmount;
        $this->due_amount = max(0, $this->total - $this->paid_amount);

        $this->payment_status = $this->due_amount <= 0 ? 'paid'
            : ($this->paid_amount > 0 ? 'partial' : 'unpaid');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeToday($query)
    {
        return $query->whereDate('sale_date', today());
    }

    public function scopeParked($query)
    {
        return $query->where('is_parked', true);
    }
}
