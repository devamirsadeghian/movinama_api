<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }


    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $username = strtolower(trim($request->input('username', '')));

            return Limit::perMinute(5)
                ->by($username . '|' . $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'success' => false,
                        'message' => __('api.auth.too_many_attempts'),
                    ], 429, $headers);
                });
        });
    }
}
