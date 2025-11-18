<?php

namespace App\Models\Inventory;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'sku',
        'barcode',
        'category_id',
        'brand_id',
        'unit_id',
        'description',
        'cost_price',
        'selling_price',
        'wholesale_price',
        'minimum_price',
        'tax_rate',
        'tax_inclusive',
        'alert_quantity',
        'is_active',
        'is_serialized',
        'track_expiry',
        'allow_negative_stock',
        'image',
        'gallery',
        'attributes',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'minimum_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_inclusive' => 'boolean',
        'is_active' => 'boolean',
        'is_serialized' => 'boolean',
        'track_expiry' => 'boolean',
        'allow_negative_stock' => 'boolean',
        'gallery' => 'array',
        'attributes' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class);
    }

    public function barcodes(): HasMany
    {
        return $this->hasMany(ProductBarcode::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(\App\Models\Sales\ProductPrice::class);
    }

    public function getStockQuantity($branchId = null): float
    {
        $query = $this->stocks();
        if ($branchId) {
            $query->where('branch_id', $branchId);
        }
        return $query->sum('quantity');
    }

    public function isLowStock($branchId = null): bool
    {
        return $this->getStockQuantity($branchId) <= $this->alert_quantity;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeLowStock($query, $branchId = null)
    {
        return $query->whereHas('stocks', function ($q) use ($branchId) {
            if ($branchId) {
                $q->where('branch_id', $branchId);
            }
            $q->whereColumn('quantity', '<=', 'products.alert_quantity');
        });
    }
}
