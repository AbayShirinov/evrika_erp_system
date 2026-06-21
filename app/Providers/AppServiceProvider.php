<?php

namespace App\Providers;

use App\Mocks\MockAcquiringService;
use App\Mocks\MockErpService;
use App\Services\AcquiringService;
use App\Services\ErpService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AcquiringService::class, MockAcquiringService::class);
        $this->app->singleton(ErpService::class, MockErpService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
