<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\InventoryService;
use App\Repositories\InventoryRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(
        private InventoryService $inventoryService,
        private InventoryRepository $inventoryRepository
    ) {}

    /**
     * Get inventory for a variant
     */
    public function show(int $variantId): JsonResponse
    {
        $inventory = $this->inventoryRepository->findByVariantId($variantId);

        if (!$inventory) {
            return response()->json(['message' => 'Inventory not found'], 404);
        }

        return response()->json([
            'data' => [
                'id' => $inventory->id,
                'product_variant_id' => $inventory->product_variant_id,
                'quantity' => $inventory->quantity,
                'reserved_quantity' => $inventory->reserved_quantity,
                'available_quantity' => $inventory->available_quantity,
                'low_stock_threshold' => $inventory->low_stock_threshold,
                'is_low_stock' => $inventory->isLowStock(),
            ],
        ]);
    }

    /**
     * Update inventory
     */
    public function update(Request $request, int $variantId): JsonResponse
    {
        $request->validate([
            'quantity' => 'required|integer|min:0',
            'low_stock_threshold' => 'sometimes|integer|min:0',
        ]);

        try {
            $inventory = $this->inventoryService->updateInventory(
                $variantId,
                $request->quantity
            );

            if ($request->has('low_stock_threshold')) {
                $inventory->update([
                    'low_stock_threshold' => $request->low_stock_threshold
                ]);
            }

            return response()->json([
                'message' => 'Inventory updated successfully',
                'data' => [
                    'id' => $inventory->id,
                    'product_variant_id' => $inventory->product_variant_id,
                    'quantity' => $inventory->quantity,
                    'reserved_quantity' => $inventory->reserved_quantity,
                    'available_quantity' => $inventory->available_quantity,
                    'low_stock_threshold' => $inventory->low_stock_threshold,
                    'is_low_stock' => $inventory->isLowStock(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update inventory',
                'error' => $e->getMessage(),
            ], 422);
        }
    }
}
