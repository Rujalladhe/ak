<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $payload = $request->attributes->get('jwt') ?? [];
        $userPerms = (array) ($payload['permissions'] ?? []);
        $roles     = (array) ($payload['roles'] ?? []);

        if (in_array('super_admin', $roles, true)) return $next($request);

        foreach ($permissions as $perm) {
            if (in_array('*', $userPerms, true) || in_array($perm, $userPerms, true)) {
                return $next($request);
            }
            [$domain] = explode('.', $perm, 2);
            if (in_array("$domain.*", $userPerms, true)) return $next($request);
        }
        abort(403, 'Insufficient permissions: ' . implode(',', $permissions));
    }
}
