<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Per device token, so one customer cannot exhaust another's limit.
        RateLimiter::for('gateway', function (Request $request) {
            $device = $request->attributes->get('device');

            return Limit::perMinute(120)->by($device ? 'device:'.$device->id : $request->ip());
        });
    }
}
