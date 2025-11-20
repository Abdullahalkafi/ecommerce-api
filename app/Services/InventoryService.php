<?php

namespace App\Services;

use App\Repositories\InventoryRepository;
use App\Models\Inventory;
use App\Events\LowStockAlert;

class InventoryService
{
    public function __construct(
        private InventoryRepository $inventoryRepository
    ) {}

    /**
     * Update inventory quantity
     * 
     * @param int $variantId
     * @param int $quantity
     * @return Inventory
     */
    public function updateInventory(int $variantId, int $quantity): Inventory
    {
        $inventory = $this->inventoryRepository->findByVariantId($variantId);
        
        if (!$inventory) {
            throw new \Exception("Inventory not found for variant ID {$variantId}");
        }
        
        $inventory->update(['quantity' => $quantity]);
        
        // Check for low stock
        if ($inventory->isLowStock()) {
            event(new LowStockAlert($inventory));
        }
        
        return $inventory->refresh();
    }

    /**
     * Check and alert for low stock items
     * 
     * @return int Number of low stock items
     */
    public function checkLowStockAlerts(): int
    {
        $lowStockItems = $this->inventoryRepository->getLowStockItems();
        
        foreach ($lowStockItems as $inventory) {
            event(new LowStockAlert($inventory));
        }
        
        return $lowStockItems->count();
    }
}