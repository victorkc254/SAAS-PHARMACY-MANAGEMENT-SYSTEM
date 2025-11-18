<?php

namespace App\Models\CRM;

use App\Models\Sales\Sale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'phone_alt',
        'address',
        'city',
        'tax_id',
        'customer_group_id',
        'type',
        'credit_limit',
        'opening_balance',
        'loyalty_points',
        'dob',
        'gender',
        'is_blacklisted',
        'blacklist_reason',
        'is_active',
        'custom_fields',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'opening_balance' => 'decimal:2',
        'loyalty_points' => 'decimal:2',
        'dob' => 'date',
        'is_blacklisted' => 'boolean',
        'is_active' => 'boolean',
        'custom_fields' => 'array',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function ledger(): HasMany
    {
        return $this->hasMany(CustomerLedger::class);
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    public function getBalance(): float
    {
        return $this->ledger()->latest()->value('balance') ?? $this->opening_balance;
    }

    public function getTotalPurchases(): float
    {
        return $this->sales()->completed()->sum('total');
    }

    public function addLoyaltyPoints(float $points, string $referenceType = null, int $referenceId = null): void
    {
        $newBalance = $this->loyalty_points + $points;

        $this->loyaltyTransactions()->create([
            'type' => 'earned',
            'points' => $points,
            'balance' => $newBalance,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
        ]);

        $this->update(['loyalty_points' => $newBalance]);
    }

    public function redeemLoyaltyPoints(float $points, string $referenceType = null, int $referenceId = null): bool
    {
        if ($points > $this->loyalty_points) {
            return false;
        }

        $newBalance = $this->loyalty_points - $points;

        $this->loyaltyTransactions()->create([
            'type' => 'redeemed',
            'points' => $points,
            'balance' => $newBalance,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
        ]);

        $this->update(['loyalty_points' => $newBalance]);

        return true;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->where('is_blacklisted', false);
    }
}
