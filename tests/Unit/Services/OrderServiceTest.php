<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\OrderService;
use App\Repositories\OrderRepository;
use App\Repositories\InventoryRepository;
use App\Models\User;
use App\Models\ProductVariant;
use App\Models\Inventory;
use App\Enums\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $orderService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orderService = app(OrderService::class);
    }

    public function test_calculates_order_totals_correctly(): void
    {
        $user = User::factory()->create();
        $variant1 = ProductVariant::factory()->create(['price' => 100.00]);
        $variant2 = ProductVariant::factory()->create(['price' => 50.00]);
        
        Inventory::factory()->for($variant1, 'productVariant')->create(['quantity' => 100]);
        Inventory::factory()->for($variant2, 'productVariant')->create(['quantity' => 100]);

        $order = $this->orderService->createOrder($user, [
            'items' => [
                ['variant_id' => $variant1->id, 'quantity' => 2],
                ['variant_id' => $variant2->id, 'quantity' => 1],
            ],
        ]);

        $this->assertEquals(250.00, $order->subtotal); // (100*2) + (50*1)
        $this->assertEquals(25.00, $order->tax); // 10% tax
        $this->assertEquals(275.00, $order->total);
    }

    public function test_validates_inventory_before_creating_order(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Insufficient stock');

        $user = User::factory()->create();
        $variant = ProductVariant::factory()->create(['price' => 100.00]);
        Inventory::factory()->for($variant, 'productVariant')->create(['quantity' => 5]);

        $this->orderService->createOrder($user, [
            'items' => [
                ['variant_id' => $variant->id, 'quantity' => 10], // More than available
            ],
        ]);
    }

    public function test_status_transition_validation(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot transition');

        $user = User::factory()->create();
        $variant = ProductVariant::factory()->create();
        Inventory::factory()->for($variant, 'productVariant')->create(['quantity' => 100]);

        $order = $this->orderService->createOrder($user, [
            'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
        ]);

        // Update to delivered
        $this->orderService->updateOrderStatus($order, OrderStatus::DELIVERED);
        
        // Try to update delivered order (should fail)
        $this->orderService->updateOrderStatus($order->fresh(), OrderStatus::PROCESSING);
    }
}
