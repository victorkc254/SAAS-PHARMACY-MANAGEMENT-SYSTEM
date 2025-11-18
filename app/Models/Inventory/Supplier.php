<?php

namespace App\Models\Inventory;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'company_name',
        'email',
        'phone',
        'phone_alt',
        'address',
        'city',
        'country',
        'tax_id',
        'supplier_category_id',
        'payment_terms',
        'opening_balance',
        'bank_name',
        'bank_account',
        'contact_person',
        'is_active',
        'custom_fields',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'is_active' => 'boolean',
        'custom_fields' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(SupplierCategory::class, 'supplier_category_id');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function ledger(): HasMany
    {
        return $this->hasMany(SupplierLedger::class);
    }

    public function getBalance(): float
    {
        return $this->ledger()->latest()->value('balance') ?? $this->opening_balance;
    }

    public function getTotalPurchases(): float
    {
        return $this->purchases()->sum('total');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
