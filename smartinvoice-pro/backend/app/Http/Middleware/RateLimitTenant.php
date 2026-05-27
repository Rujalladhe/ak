<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class RateLimitTenant
{
    public function handle(Request $request, Closure $next, int $perMinute = 120): Response
    {
        $key = ($request->attributes->get('jwt')['tenant_id'] ?? 'anon') . ':' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, $perMinute)) {
            abort(429, 'Rate limit exceeded.');
        }
        RateLimiter::hit($key, 60);
        $resp = $next($request);
        $resp->headers->set('X-RateLimit-Remaining', max(0, $perMinute - RateLimiter::attempts($key)));
        return $resp;
    }
}
