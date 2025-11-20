<?php

namespace Tests\Feature\Api\V1\Order;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Inventory;
use App\Models\Order;
use App\Enums\UserRole;
use App\Enums\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private function getAuthHeaders(User $user): array
    {
        $jwtService = app(\App\Services\JwtService::class);
        $token = $jwtService->generateAccessToken($user);
        return ['Authorization' => "Bearer {$token}"];
    }

    private function createProductWithInventory(User $vendor, int $quantity = 100): ProductVariant
    {
        $product = Product::factory()->for($vendor, 'vendor')->create();
        $variant = ProductVariant::factory()->for($product)->create();
        Inventory::factory()->for($variant, 'productVariant')->create(['quantity' => $quantity]);
        return $variant;
    }

    public function test_customer_can_create_order(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $vendor = User::factory()->create(['role' => UserRole::VENDOR]);
        $variant = $this->createProductWithInventory($vendor);

        $response = $this->postJson('/api/v1/orders', [
            'items' => [
                [
                    'variant_id' => $variant->id,
                    'quantity' => 2,
                ],
            ],
            'notes' => 'Test order',
        ], $this->getAuthHeaders($customer));

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'order_number', 'status', 'total'],
            ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'status' => OrderStatus::PENDING->value,
        ]);
    }

    public function test_order_creation_fails_with_insufficient_inventory(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $vendor = User::factory()->create(['role' => UserRole::VENDOR]);
        $variant = $this->createProductWithInventory($vendor, 5);

        $response = $this->postJson('/api/v1/orders', [
            'items' => [
                [
                    'variant_id' => $variant->id,
                    'quantity' => 10, // More than available
                ],
            ],
        ], $this->getAuthHeaders($customer));

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Failed to create order',
            ]);
    }

    public function test_inventory_is_reserved_on_order_creation(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $vendor = User::factory()->create(['role' => UserRole::VENDOR]);
        $variant = $this->createProductWithInventory($vendor, 100);

        $this->postJson('/api/v1/orders', [
            'items' => [['variant_id' => $variant->id, 'quantity' => 5]],
        ], $this->getAuthHeaders($customer));

        $inventory = $variant->inventory->fresh();
        $this->assertEquals(5, $inventory->reserved_quantity);
        $this->assertEquals(95, $inventory->available_quantity);
    }

    public function test_customer_can_view_own_orders(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        Order::factory()->for($customer)->count(3)->create();

        $response = $this->getJson('/api/v1/orders', $this->getAuthHeaders($customer));

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_customer_can_view_order_details(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $order = Order::factory()->for($customer)->create();

        $response = $this->getJson("/api/v1/orders/{$order->id}", $this->getAuthHeaders($customer));

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                ],
            ]);
    }

    public function test_customer_cannot_view_other_customer_order(): void
    {
        $customer1 = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $customer2 = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $order = Order::factory()->for($customer1)->create();

        $response = $this->getJson("/api/v1/orders/{$order->id}", $this->getAuthHeaders($customer2));

        $response->assertStatus(403);
    }

    public function test_admin_can_update_order_status(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $order = Order::factory()->for($customer)->create(['status' => OrderStatus::PENDING]);

        $response = $this->putJson("/api/v1/orders/{$order->id}/status", [
            'status' => 'processing',
            'notes' => 'Order is being processed',
        ], $this->getAuthHeaders($admin));

        $response->assertStatus(200);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::PROCESSING->value,
        ]);
    }

    public function test_customer_can_cancel_own_order(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $order = Order::factory()->for($customer)->create(['status' => OrderStatus::PENDING]);

        $response = $this->deleteJson("/api/v1/orders/{$order->id}", [
            'reason' => 'Changed my mind',
        ], $this->getAuthHeaders($customer));

        $response->assertStatus(200);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::CANCELLED->value,
        ]);
    }

    public function test_inventory_is_restored_on_order_cancellation(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $vendor = User::factory()->create(['role' => UserRole::VENDOR]);
        $variant = $this->createProductWithInventory($vendor, 100);

        // Create order
        $response = $this->postJson('/api/v1/orders', [
            'items' => [['variant_id' => $variant->id, 'quantity' => 5]],
        ], $this->getAuthHeaders($customer));

        $orderId = $response->json('data.id');

        // Cancel order
        $this->deleteJson("/api/v1/orders/{$orderId}", [], $this->getAuthHeaders($customer));

        $inventory = $variant->inventory->fresh();
        $this->assertEquals(0, $inventory->reserved_quantity);
        $this->assertEquals(100, $inventory->available_quantity);
    }
}
