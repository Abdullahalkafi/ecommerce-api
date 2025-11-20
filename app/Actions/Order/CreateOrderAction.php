<?php

// app/Actions/Order/CreateOrderAction.php

namespace App\Actions\Order;

use App\Models\User;
use App\Models\Order;
use App\Services\OrderService;

class CreateOrderAction
{
    public function __construct(
        private OrderService $orderService
    ) {}

    /**
     * Execute the action
     * 
     * @param User $user
     * @param array $orderData
     * @return Order
     */
    public function execute(User $user, array $orderData): Order
    {
        return $this->orderService->createOrder($user, $orderData);
    }
}
