<?php
namespace App\Actions\Order;

use App\Models\Order;
use App\Enums\OrderStatus;
use App\Services\OrderService;

class UpdateOrderStatusAction
{
    public function __construct(
        private OrderService $orderService
    ) {}

    /**
     * Execute the action
     * 
     * @param Order $order
     * @param OrderStatus $newStatus
     * @param string|null $notes
     * @return Order
     */
    public function execute(Order $order, OrderStatus $newStatus, ?string $notes = null): Order
    {
        return $this->orderService->updateOrderStatus($order, $newStatus, $notes);
    }
}