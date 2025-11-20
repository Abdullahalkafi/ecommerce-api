<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Repositories\OrderRepository;
use App\Repositories\InventoryRepository;
use App\Enums\OrderStatus;
use App\Events\OrderCreated;
use App\Events\OrderCancelled;
use App\Events\OrderStatusUpdated;
use Illuminate\Support\Facades\DB;
use Exception;

class OrderService
{
    public function __construct(
        private OrderRepository $orderRepository,
        private InventoryRepository $inventoryRepository
    ) {}

    /**
     * Create a new order with items
     * 
     * @param User $user
     * @param array $orderData ['items' => [['variant_id' => 1, 'quantity' => 2]], 'notes' => '...']
     * @return Order
     * @throws Exception
     */
    public function createOrder(User $user, array $orderData): Order
    {
        DB::beginTransaction();
        
        try {
            // Validate inventory availability
            $this->validateInventoryAvailability($orderData['items']);
            
            // Calculate totals
            $totals = $this->calculateOrderTotals($orderData['items']);
            
            // Create order
            $order = $this->orderRepository->create([
                'user_id' => $user->id,
                'order_number' => Order::generateOrderNumber(),
                'status' => 'pending', // USE STRING instead of OrderStatus::PENDING
                'subtotal' => $totals['subtotal'],
                'tax' => $totals['tax'],
                'total' => $totals['total'],
                'notes' => $orderData['notes'] ?? null,
            ]);
            
            // ... rest of the method
            
            // Log status history
            $order->statusHistories()->create([
                'status' => 'pending', // USE STRING
                'notes' => 'Order created',
            ]);
            
            DB::commit();
            
            event(new OrderCreated($order));
            
            return $order->load('items.productVariant.product');
            
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update order status
     * 
     * @param Order $order
     * @param OrderStatus $newStatus
     * @param string|null $notes
     * @return Order
     * @throws Exception
     */
    public function updateOrderStatus(Order $order, OrderStatus $newStatus, ?string $notes = null): Order
    {
        // Convert string status to enum for validation
        $currentStatus = OrderStatus::from($order->status);
        
        if (!$currentStatus->canTransitionTo($newStatus)) {
            throw new Exception("Cannot transition from {$order->status} to {$newStatus->value}");
        }
        
        DB::beginTransaction();
        
        try {
            $oldStatus = $order->status;
            
            $order->update(['status' => $newStatus->value]); // Store as string
            
            // Log status change
            $order->statusHistories()->create([
                'status' => $newStatus->value,
                'notes' => $notes ?? "Status changed from {$oldStatus} to {$newStatus->value}",
            ]);
            
            // If shipped, confirm inventory deduction
            if ($newStatus === OrderStatus::SHIPPED) {
                $this->confirmOrderInventory($order);
            }
            
            DB::commit();
            
            // Fire event
            event(new OrderStatusUpdated($order, OrderStatus::from($oldStatus), $newStatus));
            
            return $order->refresh();
            
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    /**
     * Cancel an order and restore inventory
     * 
     * @param Order $order
     * @param string|null $reason
     * @return Order
     * @throws Exception
     */
    public function cancelOrder(Order $order, ?string $reason = null): Order
    {
        if (!$order->canBeCancelled()) {
            throw new Exception('Order cannot be cancelled in current status');
        }
        
        DB::beginTransaction();
        
        try {
            $oldStatus = $order->status;
            
            $order->update(['status' => OrderStatus::CANCELLED]);
            
            // Log cancellation
            $order->statusHistories()->create([
                'status' => OrderStatus::CANCELLED->value,
                'notes' => $reason ?? 'Order cancelled',
            ]);
            
            // Release reserved inventory
            foreach ($order->items as $item) {
                $this->inventoryRepository->releaseStock(
                    $item->product_variant_id,
                    $item->quantity
                );
            }
            
            DB::commit();
            
            // Fire event
            event(new OrderCancelled($order));
            
            return $order->refresh();
            
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Validate inventory availability for order items
     * 
     * @param array $items
     * @throws Exception
     */
    private function validateInventoryAvailability(array $items): void
    {
        foreach ($items as $item) {
            $inventory = $this->inventoryRepository->findByVariantId($item['variant_id']);
            
            if (!$inventory || !$inventory->hasAvailableStock($item['quantity'])) {
                throw new Exception(
                    "Insufficient stock for variant ID {$item['variant_id']}. " .
                    "Requested: {$item['quantity']}, Available: " . 
                    ($inventory ? $inventory->available_quantity : 0)
                );
            }
        }
    }

    /**
     * Calculate order totals
     * 
     * @param array $items
     * @return array ['subtotal' => float, 'tax' => float, 'total' => float]
     */
    private function calculateOrderTotals(array $items): array
    {
        $subtotal = 0;
        
        foreach ($items as $item) {
            $variant = \App\Models\ProductVariant::findOrFail($item['variant_id']);
            $subtotal += $variant->price * $item['quantity'];
        }
        
        $taxRate = 0.10; // 10% tax
        $tax = $subtotal * $taxRate;
        $total = $subtotal + $tax;
        
        return [
            'subtotal' => round($subtotal, 2),
            'tax' => round($tax, 2),
            'total' => round($total, 2),
        ];
    }

    /**
     * Confirm inventory deduction when order is shipped
     * 
     * @param Order $order
     */
    private function confirmOrderInventory(Order $order): void
    {
        foreach ($order->items as $item) {
            $this->inventoryRepository->confirmStock(
                $item->product_variant_id,
                $item->quantity
            );
        }
    }
}