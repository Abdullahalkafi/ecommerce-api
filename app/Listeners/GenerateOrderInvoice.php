<?php

namespace App\Listeners;

use App\Events\OrderCreated;
use App\Jobs\GenerateInvoicePdf;
use Illuminate\Contracts\Queue\ShouldQueue;

class GenerateOrderInvoice implements ShouldQueue
{
    public function handle(OrderCreated $event): void
    {
        GenerateInvoicePdf::dispatch($event->order);
    }
}
