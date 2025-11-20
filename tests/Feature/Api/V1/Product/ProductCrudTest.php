<?php

namespace Tests\Feature\Api\V1\Product;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsVendor(): User
    {
        $vendor = User::factory()->create(['role' => UserRole::VENDOR]);
        $this->actingAs($vendor);
        return $vendor;
    }

    private function getAuthHeaders(User $user): array
    {
        $jwtService = app(\App\Services\JwtService::class);
        $token = $jwtService->generateAccessToken($user);
        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_vendor_can_create_product(): void
    {
        $vendor = $this->actingAsVendor();

        $response = $this->postJson('/api/v1/products', [
            'name' => 'Test Product',
            'description' => 'Test Description',
            'base_price' => 99.99,
            'variants' => [
                [
                    'sku' => 'TEST-001',
                    'name' => 'Default',
                    'price' => 99.99,
                    'quantity' => 100,
                ]
            ],
        ], $this->getAuthHeaders($vendor));

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'name',
                    'slug',
                    'variants',
                ],
            ]);

        $this->assertDatabaseHas('products', [
            'name' => 'Test Product',
            'vendor_id' => $vendor->id,
        ]);
    }

    public function test_customer_cannot_create_product(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        
        $response = $this->postJson('/api/v1/products', [
            'name' => 'Test Product',
            'base_price' => 99.99,
            'variants' => [['sku' => 'TEST', 'name' => 'Default', 'price' => 99.99]],
        ], $this->getAuthHeaders($customer));

        $response->assertStatus(403);
    }

    public function test_can_list_products(): void
    {
        $vendor = $this->actingAsVendor();
        Product::factory()->count(5)->for($vendor, 'vendor')->create();

        $response = $this->getJson('/api/v1/products', $this->getAuthHeaders($vendor));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'base_price'],
                ],
                'meta' => ['current_page', 'last_page', 'total'],
            ]);
    }

    public function test_can_show_product(): void
    {
        $vendor = $this->actingAsVendor();
        $product = Product::factory()->for($vendor, 'vendor')->create();

        $response = $this->getJson("/api/v1/products/{$product->id}", $this->getAuthHeaders($vendor));

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $product->id,
                    'name' => $product->name,
                ],
            ]);
    }

    public function test_vendor_can_update_own_product(): void
    {
        $vendor = $this->actingAsVendor();
        $product = Product::factory()->for($vendor, 'vendor')->create();

        $response = $this->putJson("/api/v1/products/{$product->id}", [
            'name' => 'Updated Product Name',
            'base_price' => 149.99,
        ], $this->getAuthHeaders($vendor));

        $response->assertStatus(200);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Product Name',
        ]);
    }

    public function test_vendor_cannot_update_other_vendor_product(): void
    {
        $vendor1 = User::factory()->create(['role' => UserRole::VENDOR]);
        $vendor2 = $this->actingAsVendor();
        
        $product = Product::factory()->for($vendor1, 'vendor')->create();

        $response = $this->putJson("/api/v1/products/{$product->id}", [
            'name' => 'Updated Name',
        ], $this->getAuthHeaders($vendor2));

        $response->assertStatus(403);
    }

    public function test_vendor_can_delete_own_product(): void
    {
        $vendor = $this->actingAsVendor();
        $product = Product::factory()->for($vendor, 'vendor')->create();

        $response = $this->deleteJson("/api/v1/products/{$product->id}", [], $this->getAuthHeaders($vendor));

        $response->assertStatus(200);

        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);
    }

    public function test_can_search_products(): void
    {
        $vendor = $this->actingAsVendor();
        Product::factory()->for($vendor, 'vendor')->create(['name' => 'Laptop Computer']);
        Product::factory()->for($vendor, 'vendor')->create(['name' => 'Gaming Mouse']);

        $response = $this->getJson('/api/v1/products/search?q=laptop', $this->getAuthHeaders($vendor));

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }
}
