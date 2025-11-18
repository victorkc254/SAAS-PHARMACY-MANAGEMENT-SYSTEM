<?php

namespace App\Models\Accounting;

use App\Models\User;
use App\Models\Core\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference',
        'branch_id',
        'payment_for',
        'payable_type',
        'payable_id',
        'payment_method_id',
        'amount',
        'transaction_id',
        'notes',
        'status',
        'user_id',
        'payment_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($payment) {
            if (!$payment->reference) {
                $payment->reference = static::generateReference();
            }
        });
    }

    public static function generateReference(): string
    {
        return 'PAY-' . strtoupper(uniqid());
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeForSales($query)
    {
        return $query->where('payment_for', 'sale');
    }

    public function scopeForPurchases($query)
    {
        return $query->where('payment_for', 'purchase');
    }
}
