<?php

namespace App\Listeners;

use App\Events\OrderStatusUpdated;
use App\Jobs\SendOrderNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendOrderStatusEmail implements ShouldQueue
{
    public function handle(OrderStatusUpdated $event): void
    {
        SendOrderNotification::dispatch($event->order, 'status_updated');
    }
}