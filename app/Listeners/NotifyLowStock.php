<?php

namespace App\Listeners;

use App\Events\LowStockAlert;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyLowStock implements ShouldQueue
{
    public function handle(LowStockAlert $event): void
    {
        $inventory = $event->inventory;
        $product = $inventory->productVariant->product;
        
        Log::warning('Low stock alert', [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'variant_id' => $inventory->productVariant->id,
            'variant_sku' => $inventory->productVariant->sku,
            'available_quantity' => $inventory->available_quantity,
            'threshold' => $inventory->low_stock_threshold,
        ]);
        
        // Here you can send email to vendor/admin
        // Mail::to($product->vendor->email)->send(new LowStockNotification($inventory));
    }
}
