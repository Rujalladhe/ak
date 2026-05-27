<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\Auth\JwtService;
use App\Services\Tenant\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantScope
{
    public function __construct(private TenantContext $ctx, private JwtService $jwt) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (!$token) abort(401, 'Missing bearer token.');

        try {
            $payload = $this->jwt->decode($token);
        } catch (\Throwable $e) {
            abort(401, 'Invalid or expired token.');
        }

        // Super admins are not tenant-scoped.
        $isSuper = in_array('super_admin', $payload['roles'] ?? [], true);

        if ($isSuper && $request->header('X-Tenant-Id')) {
            // Super admin impersonating a tenant.
            $tenant = Tenant::query()->find($request->header('X-Tenant-Id'));
        } else {
            $tenant = $payload['tenant_id'] ? Tenant::query()->find($payload['tenant_id']) : null;
        }

        if (!$isSuper && !$tenant) abort(401, 'Tenant not found.');
        if ($tenant && !$tenant->isActive()) abort(403, 'Tenant suspended.');

        if ($tenant) $this->ctx->set($tenant);
        $request->attributes->set('jwt', $payload);
        $request->attributes->set('user_id', $payload['sub'] ?? null);

        return $next($request);
    }
}
