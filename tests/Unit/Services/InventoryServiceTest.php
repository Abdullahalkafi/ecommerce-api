<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\InventoryService;
use App\Models\ProductVariant;
use App\Models\Inventory;
use App\Events\LowStockAlert;
use Illuminate\Support\Facades\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private InventoryService $inventoryService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inventoryService = app(InventoryService::class);
    }

    public function test_updates_inventory_quantity(): void
    {
        $variant = ProductVariant::factory()->create();
        $inventory = Inventory::factory()->for($variant, 'productVariant')->create([
            'quantity' => 100,
        ]);

        $updated = $this->inventoryService->updateInventory($variant->id, 150);

        $this->assertEquals(150, $updated->quantity);
    }

    public function test_fires_low_stock_alert_when_threshold_reached(): void
    {
        Event::fake();

        $variant = ProductVariant::factory()->create();
        $inventory = Inventory::factory()->for($variant, 'productVariant')->create([
            'quantity' => 5,
            'low_stock_threshold' => 10,
        ]);

        $this->inventoryService->updateInventory($variant->id, 5);

        Event::assertDispatched(LowStockAlert::class);
    }

    public function test_calculates_available_quantity_correctly(): void
    {
        $variant = ProductVariant::factory()->create();
        $inventory = Inventory::factory()->for($variant, 'productVariant')->create([
            'quantity' => 100,
            'reserved_quantity' => 20,
        ]);

        $this->assertEquals(80, $inventory->available_quantity);
    }
}
