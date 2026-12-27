<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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

        RateLimiter::for('unggah-peta', fn (Request $request) => Limit::perMinute(config('atlas.unggah_peta.per_menit'))
            ->by($request->user()->id));
    }
}
