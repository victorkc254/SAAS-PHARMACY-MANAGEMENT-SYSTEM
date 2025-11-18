<?php

namespace App\Models\Core;

use App\Models\User;
use App\Models\Sales\Sale;
use App\Models\Inventory\Stock;
use App\Models\Accounting\Expense;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Branch extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'phone',
        'email',
        'address',
        'city',
        'country',
        'currency',
        'timezone',
        'tax_id',
        'tax_rate',
        'tax_inclusive',
        'receipt_header',
        'receipt_footer',
        'logo',
        'is_main',
        'is_active',
        'settings',
    ];

    protected $casts = [
        'tax_rate' => 'decimal:2',
        'tax_inclusive' => 'boolean',
        'is_main' => 'boolean',
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeMain($query)
    {
        return $query->where('is_main', true);
    }
}
