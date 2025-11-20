<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Inventory;
use App\Enums\UserRole;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create Admin
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => UserRole::ADMIN,
        ]);

        // Create Vendors
        $vendors = User::factory()->count(5)->create([
            'role' => UserRole::VENDOR,
        ]);

        // Create Customers
        $customers = User::factory()->count(20)->create([
            'role' => UserRole::CUSTOMER,
        ]);

        // Create Products for each vendor
        foreach ($vendors as $vendor) {
            $products = Product::factory()->count(10)->for($vendor, 'vendor')->create();

            foreach ($products as $product) {
                // Create 1-3 variants per product
                $variantCount = rand(1, 3);
                
                for ($i = 0; $i < $variantCount; $i++) {
                    $variant = ProductVariant::factory()->for($product)->create([
                        'sku' => strtoupper(uniqid('SKU-')),
                        'name' => $variantCount > 1 ? "Variant " . ($i + 1) : "Default",
                    ]);

                    // Create inventory for variant
                    Inventory::factory()->for($variant, 'productVariant')->create([
                        'quantity' => rand(50, 500),
                        'reserved_quantity' => 0,
                        'low_stock_threshold' => 20,
                    ]);
                }
            }
        }

        $this->command->info('Database seeded successfully!');
        $this->command->info('Admin: admin@example.com / password');
        $this->command->info('Vendors and customers created with default password: password');
    }
}
