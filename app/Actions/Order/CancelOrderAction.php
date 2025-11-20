<?php
namespace App\Actions\Order;

use App\Models\Order;
use App\Services\OrderService;

class CancelOrderAction
{
    public function __construct(
        private OrderService $orderService
    ) {}

    /**
     * Execute the action
     * 
     * @param Order $order
     * @param string|null $reason
     * @return Order
     */
    public function execute(Order $order, ?string $reason = null): Order
    {
        return $this->orderService->cancelOrder($order, $reason);
    }
}
