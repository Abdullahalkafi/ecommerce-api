<?php

namespace App\Jobs;

use App\Services\ProductService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessBulkProductImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public array $csvData,
        public int $vendorId
    ) {}

    public function handle(ProductService $productService): void
    {
        $result = $productService->bulkImport($this->csvData, $this->vendorId);
        
        \Log::info("Bulk product import completed", $result);
    }
}
