<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LoginRateLimitResponse
{
    use ApiResponse;

    public function handle(Request $request, Closure $next): Response
    {
        try {
            return $next($request);
        } catch (\Illuminate\Http\Exceptions\ThrottleRequestsException $exception) {
            return self::error(
                __('api.auth.too_many_attempts'),
                429
            );
        }
    }
}
