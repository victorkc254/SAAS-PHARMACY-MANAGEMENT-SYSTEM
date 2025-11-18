<?php

namespace App\Services\Inventory;

use App\Models\Inventory\Stock;
use App\Models\Inventory\StockMovement;
use App\Models\Inventory\StockBatch;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function getStock(int $branchId, int $productId, ?int $variationId = null): Stock
    {
        return Stock::firstOrCreate([
            'branch_id' => $branchId,
            'product_id' => $productId,
            'variation_id' => $variationId,
        ], [
            'quantity' => 0,
            'reserved_quantity' => 0,
        ]);
    }

    public function increaseStock(
        int $branchId,
        int $productId,
        float $quantity,
        string $referenceType,
        int $referenceId,
        int $userId,
        ?int $variationId = null,
        ?string $notes = null
    ): Stock {
        return DB::transaction(function () use ($branchId, $productId, $quantity, $referenceType, $referenceId, $userId, $variationId, $notes) {
            $stock = $this->getStock($branchId, $productId, $variationId);
            $beforeQuantity = $stock->quantity;

            $stock->increase($quantity);

            $this->recordMovement(
                $branchId,
                $productId,
                'in',
                $quantity,
                $beforeQuantity,
                $stock->quantity,
                $referenceType,
                $referenceId,
                $userId,
                $variationId,
                $notes
            );

            return $stock;
        });
    }

    public function decreaseStock(
        int $branchId,
        int $productId,
        float $quantity,
        string $referenceType,
        int $referenceId,
        int $userId,
        ?int $variationId = null,
        ?string $notes = null
    ): Stock {
        return DB::transaction(function () use ($branchId, $productId, $quantity, $referenceType, $referenceId, $userId, $variationId, $notes) {
            $stock = $this->getStock($branchId, $productId, $variationId);
            $beforeQuantity = $stock->quantity;

            $stock->decrease($quantity);

            $this->recordMovement(
                $branchId,
                $productId,
                'out',
                $quantity,
                $beforeQuantity,
                $stock->quantity,
                $referenceType,
                $referenceId,
                $userId,
                $variationId,
                $notes
            );

            return $stock;
        });
    }

    public function adjustStock(
        int $branchId,
        int $productId,
        float $quantity,
        string $type, // addition or subtraction
        string $reason,
        int $userId,
        ?int $variationId = null
    ): Stock {
        if ($type === 'addition') {
            return $this->increaseStock(
                $branchId,
                $productId,
                $quantity,
                'adjustment',
                0,
                $userId,
                $variationId,
                $reason
            );
        }

        return $this->decreaseStock(
            $branchId,
            $productId,
            $quantity,
            'adjustment',
            0,
            $userId,
            $variationId,
            $reason
        );
    }

    public function transferStock(
        int $fromBranchId,
        int $toBranchId,
        int $productId,
        float $quantity,
        int $userId,
        ?int $variationId = null
    ): void {
        DB::transaction(function () use ($fromBranchId, $toBranchId, $productId, $quantity, $userId, $variationId) {
            $this->decreaseStock(
                $fromBranchId,
                $productId,
                $quantity,
                'transfer_out',
                $toBranchId,
                $userId,
                $variationId
            );

            $this->increaseStock(
                $toBranchId,
                $productId,
                $quantity,
                'transfer_in',
                $fromBranchId,
                $userId,
                $variationId
            );
        });
    }

    public function addBatch(
        int $branchId,
        int $productId,
        float $quantity,
        float $costPrice,
        ?string $batchNumber = null,
        ?string $manufactureDate = null,
        ?string $expiryDate = null,
        ?int $purchaseId = null,
        ?int $variationId = null
    ): StockBatch {
        return StockBatch::create([
            'branch_id' => $branchId,
            'product_id' => $productId,
            'variation_id' => $variationId,
            'batch_number' => $batchNumber,
            'quantity' => $quantity,
            'cost_price' => $costPrice,
            'manufacture_date' => $manufactureDate,
            'expiry_date' => $expiryDate,
            'purchase_id' => $purchaseId,
        ]);
    }

    protected function recordMovement(
        int $branchId,
        int $productId,
        string $type,
        float $quantity,
        float $beforeQuantity,
        float $afterQuantity,
        string $referenceType,
        int $referenceId,
        int $userId,
        ?int $variationId = null,
        ?string $notes = null
    ): StockMovement {
        return StockMovement::create([
            'branch_id' => $branchId,
            'product_id' => $productId,
            'variation_id' => $variationId,
            'type' => $type,
            'quantity' => $quantity,
            'before_quantity' => $beforeQuantity,
            'after_quantity' => $afterQuantity,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'notes' => $notes,
            'user_id' => $userId,
        ]);
    }

    public function getLowStockProducts(int $branchId): \Illuminate\Support\Collection
    {
        return Stock::where('branch_id', $branchId)
            ->with('product')
            ->get()
            ->filter(fn ($stock) => $stock->product && $stock->quantity <= $stock->product->alert_quantity);
    }

    public function getExpiringProducts(int $branchId, int $daysAhead = 30): \Illuminate\Support\Collection
    {
        return StockBatch::where('branch_id', $branchId)
            ->where('quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', now()->addDays($daysAhead))
            ->with('product')
            ->get();
    }
}
