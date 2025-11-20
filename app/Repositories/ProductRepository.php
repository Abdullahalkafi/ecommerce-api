<?php
namespace App\Repositories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductRepository extends BaseRepository
{
    public function __construct(Product $model)
    {
        $this->model = $model;
    }

    public function findBySlug(string $slug): ?Product
    {
        return $this->model->where('slug', $slug)->first();
    }

    public function findByVendor(int $vendorId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->where('vendor_id', $vendorId)
            ->with('variants.inventory')
            ->paginate($perPage);
    }

    public function search(string $query, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->where(function($q) use ($query) {
                $q->where('name', 'LIKE', "%{$query}%")
                ->orWhere('description', 'LIKE', "%{$query}%");
            })
            ->with('variants.inventory')
            ->paginate($perPage);
    }

    public function getActiveProducts(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->active()
            ->with('variants.inventory')
            ->paginate($perPage);
    }

    public function getWithVariants(int $id): ?Product
    {
        return $this->model
            ->with('variants.inventory', 'vendor')
            ->find($id);
    }

    public function getLowStockProducts(): Collection
    {
        return $this->model
            ->with(['variants.inventory' => function ($query) {
                $query->whereRaw('quantity - reserved_quantity <= low_stock_threshold');
            }])
            ->whereHas('variants.inventory', function ($query) {
                $query->whereRaw('quantity - reserved_quantity <= low_stock_threshold');
            })
            ->get();
    }
}