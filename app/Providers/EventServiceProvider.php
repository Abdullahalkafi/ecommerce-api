<?php


namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use App\Events\OrderCreated;
use App\Events\OrderCancelled;
use App\Events\OrderStatusUpdated;
use App\Events\LowStockAlert;
use App\Listeners\SendOrderConfirmationEmail;
use App\Listeners\GenerateOrderInvoice;
use App\Listeners\SendOrderStatusEmail;
use App\Listeners\NotifyLowStock;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        OrderCreated::class => [
            SendOrderConfirmationEmail::class,
            GenerateOrderInvoice::class,
        ],
        OrderStatusUpdated::class => [
            SendOrderStatusEmail::class,
        ],
        OrderCancelled::class => [
            SendOrderStatusEmail::class,
        ],
        LowStockAlert::class => [
            NotifyLowStock::class,
        ],
    ];

    public function boot(): void
    {
        //
    }
}