<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Query N+1 langsung terlihat sebagai error saat pengembangan, bukan di produksi
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
