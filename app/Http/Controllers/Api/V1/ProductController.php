<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Requests\Product\BulkImportRequest;
use App\Http\Resources\ProductResource;
use App\Services\ProductService;
use App\Repositories\ProductRepository;
use App\Jobs\ProcessBulkProductImport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private ProductService $productService,
        private ProductRepository $productRepository
    ) {}

    /**
     * Get all products
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);
        
        if (auth()->user()->isVendor()) {
            $products = $this->productRepository->findByVendor(
                auth()->id(),
                $perPage
            );
        } else {
            $products = $this->productRepository->getActiveProducts($perPage);
        }

        return response()->json([
            'data' => ProductResource::collection($products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    /**
     * Store a new product
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['vendor_id'] = auth()->id();

        $product = $this->productService->createProduct($data);

        return response()->json([
            'message' => 'Product created successfully',
            'data' => new ProductResource($product),
        ], 201);
    }

    /**
     * Get a single product
     */
    public function show(int $id): JsonResponse
    {
        $product = $this->productRepository->getWithVariants($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        // Vendors can only see their own products
        if (auth()->user()->isVendor() && $product->vendor_id !== auth()->id()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json([
            'data' => new ProductResource($product),
        ]);
    }

    /**
     * Update a product
     */
    public function update(UpdateProductRequest $request, int $id): JsonResponse
    {
        $product = $this->productRepository->find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        // Vendors can only update their own products
        if (auth()->user()->isVendor() && $product->vendor_id !== auth()->id()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $product = $this->productService->updateProduct($product, $request->validated());

        return response()->json([
            'message' => 'Product updated successfully',
            'data' => new ProductResource($product),
        ]);
    }

    /**
     * Delete a product
     */
    public function destroy(int $id): JsonResponse
    {
        $product = $this->productRepository->find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        // Vendors can only delete their own products
        if (auth()->user()->isVendor() && $product->vendor_id !== auth()->id()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        try {
            $this->productService->deleteProduct($product);

            return response()->json([
                'message' => 'Product deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Cannot delete product',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Search products
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:2',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        $products = $this->productRepository->search(
            $request->input('q'),
            $request->input('per_page', 15)
        );

        return response()->json([
            'data' => ProductResource::collection($products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    /**
     * Bulk import products
     */
    public function bulkImport(BulkImportRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $csvData = array_map('str_getcsv', file($file->getRealPath()));
        
        // Remove header row
        $headers = array_shift($csvData);
        
        // Convert to associative array
        $data = array_map(function($row) use ($headers) {
            return array_combine($headers, $row);
        }, $csvData);

        // Queue the import job
        ProcessBulkProductImport::dispatch($data, auth()->id());

        return response()->json([
            'message' => 'Bulk import job queued successfully',
            'items_count' => count($data),
        ], 202);
    }
}