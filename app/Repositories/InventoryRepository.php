<?php

namespace App\Repositories;

use App\Models\Inventory;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;

class InventoryRepository extends BaseRepository
{
    public function __construct(Inventory $model)
    {
        $this->model = $model;
    }

    public function findByVariantId(int $variantId): ?Inventory
    {
        return $this->model
            ->where('product_variant_id', $variantId)
            ->first();
    }

    public function reserveStock(int $variantId, int $quantity): bool
    {
        $inventory = $this->findByVariantId($variantId);
        
        if (!$inventory || !$inventory->hasAvailableStock($quantity)) {
            return false;
        }

        $inventory->reserved_quantity += $quantity;
        return $inventory->save();
    }

    public function releaseStock(int $variantId, int $quantity): bool
    {
        $inventory = $this->findByVariantId($variantId);
        
        if (!$inventory) {
            return false;
        }

        $inventory->reserved_quantity = max(0, $inventory->reserved_quantity - $quantity);
        return $inventory->save();
    }

    public function confirmStock(int $variantId, int $quantity): bool
    {
        $inventory = $this->findByVariantId($variantId);
        
        if (!$inventory) {
            return false;
        }

        $inventory->quantity -= $quantity;
        $inventory->reserved_quantity = max(0, $inventory->reserved_quantity - $quantity);
        return $inventory->save();
    }

    public function getLowStockItems(): Collection
    {
        return $this->model
            ->with('productVariant.product')
            ->whereRaw('quantity - reserved_quantity <= low_stock_threshold')
            ->get();
    }

    public function bulkUpdate(array $updates): bool
    {
        foreach ($updates as $variantId => $data) {
            $inventory = $this->findByVariantId($variantId);
            if ($inventory) {
                $inventory->update($data);
            }
        }
        return true;
    }
}