<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        \App\Console\Commands\CheckLowStockCommand::class,
    ];

    protected function schedule(Schedule $schedule): void
    {
        // Check low stock every hour
        $schedule->command('inventory:check-low-stock')
                 ->hourly()
                 ->withoutOverlapping();

        // Clean up expired refresh tokens daily
        $schedule->call(function () {
            \App\Models\RefreshToken::where('expires_at', '<', now())->delete();
        })->daily();

        // Clean up old failed jobs weekly
        $schedule->command('queue:prune-failed --hours=168')
                 ->weekly();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}