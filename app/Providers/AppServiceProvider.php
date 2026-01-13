<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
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
        RateLimiter::for('api', function (Request $request) {
            $key = optional($request->user())->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(config('api.rate_limit_per_minute'))->by($key);
        });

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(config('api.auth_rate_limit_per_minute'))->by($request->ip());
        });
    }
}
