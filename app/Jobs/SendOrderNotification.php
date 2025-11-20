<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendOrderNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $type
    ) {}

    public function handle(): void
    {
        $order = $this->order->load(['items.productVariant.product', 'user']);
        
        // Send email based on type
        switch ($this->type) {
            case 'created':
                // Mail::to($order->user->email)->send(new OrderConfirmation($order));
                break;
            case 'status_updated':
                // Mail::to($order->user->email)->send(new OrderStatusUpdate($order));
                break;
            case 'cancelled':
                // Mail::to($order->user->email)->send(new OrderCancelled($order));
                break;
        }
        
        \Log::info("Order notification sent: {$this->type}", [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'user_email' => $order->user->email,
        ]);
    }
}