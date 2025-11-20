<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Repositories\ProductRepository;
use App\Repositories\InventoryRepository;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Exception;

class ProductService
{
    public function __construct(
        private ProductRepository $productRepository,
        private InventoryRepository $inventoryRepository
    ) {}

    /**
     * Create product with variants
     * 
     * @param array $data
     * @return Product
     * @throws Exception
     */
    public function createProduct(array $data): Product
    {
        DB::beginTransaction();
        
        try {
            $productData = [
                'vendor_id' => $data['vendor_id'],
                'name' => $data['name'],
                'slug' => $data['slug'] ?? Str::slug($data['name']),
                'description' => $data['description'] ?? null,
                'base_price' => $data['base_price'],
                'status' => $data['status'] ?? 'active',
            ];
            
            $product = $this->productRepository->create($productData);
            
            // Create variants if provided
            if (isset($data['variants']) && is_array($data['variants'])) {
                foreach ($data['variants'] as $variantData) {
                    $variant = $product->variants()->create([
                        'sku' => $variantData['sku'],
                        'name' => $variantData['name'],
                        'price' => $variantData['price'],
                        'attributes' => $variantData['attributes'] ?? null,
                    ]);
                    
                    // Create inventory record
                    $variant->inventory()->create([
                        'quantity' => $variantData['quantity'] ?? 0,
                        'reserved_quantity' => 0,
                        'low_stock_threshold' => $variantData['low_stock_threshold'] ?? 10,
                    ]);
                }
            }
            
            DB::commit();
            
            return $product->load('variants.inventory');
            
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update product
     * 
     * @param Product $product
     * @param array $data
     * @return Product
     */
    public function updateProduct(Product $product, array $data): Product
    {
        $updateData = array_filter([
            'name' => $data['name'] ?? null,
            'slug' => isset($data['name']) ? Str::slug($data['name']) : null,
            'description' => $data['description'] ?? null,
            'base_price' => $data['base_price'] ?? null,
            'status' => $data['status'] ?? null,
        ], fn($value) => $value !== null);
        
        $this->productRepository->update($product, $updateData);
        
        return $product->refresh()->load('variants.inventory');
    }

    /**
     * Delete product
     * 
     * @param Product $product
     * @return bool
     * @throws Exception
     */
    public function deleteProduct(Product $product): bool
    {
        // Check if product has any orders
        $hasOrders = DB::table('order_items')
            ->whereIn('product_variant_id', $product->variants->pluck('id'))
            ->exists();
        
        if ($hasOrders) {
            throw new Exception('Cannot delete product with existing orders');
        }
        
        return $this->productRepository->delete($product);
    }

    /**
     * Bulk import products from CSV data
     * 
     * @param array $csvData
     * @param int $vendorId
     * @return array ['success' => int, 'failed' => int, 'errors' => array]
     */
    public function bulkImport(array $csvData, int $vendorId): array
    {
        $successCount = 0;
        $failedCount = 0;
        $errors = [];
        
        foreach ($csvData as $index => $row) {
            try {
                DB::beginTransaction();
                
                // Validate required fields
                if (empty($row['name']) || empty($row['sku']) || empty($row['price'])) {
                    throw new Exception('Missing required fields');
                }
                
                $productData = [
                    'vendor_id' => $vendorId,
                    'name' => $row['name'],
                    'description' => $row['description'] ?? null,
                    'base_price' => $row['price'],
                    'variants' => [[
                        'sku' => $row['sku'],
                        'name' => $row['variant_name'] ?? 'Default',
                        'price' => $row['price'],
                        'quantity' => $row['quantity'] ?? 0,
                        'low_stock_threshold' => $row['low_stock_threshold'] ?? 10,
                    ]],
                ];
                
                $this->createProduct($productData);
                
                DB::commit();
                $successCount++;
                
            } catch (Exception $e) {
                DB::rollBack();
                $failedCount++;
                $errors[] = "Row " . ($index + 1) . ": " . $e->getMessage();
            }
        }
        
        return [
            'success' => $successCount,
            'failed' => $failedCount,
            'errors' => $errors,
        ];
    }
}