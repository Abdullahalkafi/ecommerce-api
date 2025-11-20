<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\CheckLowStockAlerts;

class CheckLowStockCommand extends Command
{
    protected $signature = 'inventory:check-low-stock';
    protected $description = 'Check for low stock items and send alerts';

    public function handle(): int
    {
        $this->info('Checking for low stock items...');
        
        CheckLowStockAlerts::dispatch();
        
        $this->info('Low stock check job queued successfully!');
        
        return Command::SUCCESS;
    }
}
