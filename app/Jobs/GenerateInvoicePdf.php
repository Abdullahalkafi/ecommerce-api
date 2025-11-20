<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class GenerateInvoicePdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Order $order
    ) {}

    public function handle(): void
    {
        $order = $this->order->load(['items.productVariant.product', 'user']);
        
        // Generate PDF
        $pdf = Pdf::loadView('invoices.template', [
            'order' => $order,
        ]);
        
        // Save PDF to storage
        $filename = "invoices/{$order->order_number}.pdf";
        Storage::put($filename, $pdf->output());
        
        // You could also attach this to an email
    }
}
