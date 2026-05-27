<?php

use App\Http\Middleware\EnsureTenantScope;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\RateLimitTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api:     __DIR__ . '/../routes/api.php',
        web:     __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'tenant'             => EnsureTenantScope::class,
            'permission'         => PermissionMiddleware::class,
            'rate_limit_tenant'  => RateLimitTenant::class,
        ]);
        $middleware->web(append: []);
        $middleware->api(prepend: []);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, $request) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors'  => $e->errors(),
            ], 422);
        });
        $exceptions->render(function (\Throwable $e, $request) {
            if ($request->is('api/*')) {
                $status = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;
                return response()->json([
                    'message' => $e->getMessage(),
                    'code'    => $status,
                ], in_array($status, [400,401,403,404,409,422,429]) ? $status : 500);
            }
        });
    })
    ->create();
