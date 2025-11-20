<?php
namespace App\Repositories;

use App\Models\Order;
use App\Enums\OrderStatus;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class OrderRepository extends BaseRepository
{
    public function __construct(Order $model)
    {
        $this->model = $model;
    }

    public function findByOrderNumber(string $orderNumber): ?Order
    {
        return $this->model
            ->where('order_number', $orderNumber)
            ->with(['items.productVariant.product', 'user'])
            ->first();
    }

    public function findWithRelations(int $id): ?Order
    {
        return $this->model
            ->with(['items.productVariant.product', 'user', 'statusHistories'])
            ->find($id);
    }

    public function getByUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->where('user_id', $userId)
            ->with('items.productVariant.product')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function getByStatus(OrderStatus $status, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->where('status', $status)
            ->with(['items.productVariant.product', 'user'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function getByVendor(int $vendorId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->whereHas('items.productVariant.product', function ($query) use ($vendorId) {
                $query->where('vendor_id', $vendorId);
            })
            ->with(['items.productVariant.product', 'user'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function getPendingOrders(): Collection
    {
        return $this->model
            ->where('status', OrderStatus::PENDING)
            ->with('items.productVariant.inventory')
            ->get();
    }
}