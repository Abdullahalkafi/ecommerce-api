<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind repositories
        $this->app->bind(
            \App\Repositories\ProductRepository::class,
            fn($app) => new \App\Repositories\ProductRepository(
                $app->make(\App\Models\Product::class)
            )
        );

        $this->app->bind(
            \App\Repositories\OrderRepository::class,
            fn($app) => new \App\Repositories\OrderRepository(
                $app->make(\App\Models\Order::class)
            )
        );

        $this->app->bind(
            \App\Repositories\InventoryRepository::class,
            fn($app) => new \App\Repositories\InventoryRepository(
                $app->make(\App\Models\Inventory::class)
            )
        );

        $this->app->bind(
            \App\Repositories\UserRepository::class,
            fn($app) => new \App\Repositories\UserRepository(
                $app->make(\App\Models\User::class)
            )
        );
    }

    public function boot(): void
    {
        // API Rate Limiting
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
