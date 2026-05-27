<?php

return [
    'secret' => env('JWT_SECRET'),
    'algo'   => env('JWT_ALGO', 'HS256'),
    'ttl'    => env('JWT_TTL', 15),
    'refresh_ttl' => env('JWT_REFRESH_TTL', 60 * 24 * 30),
    'leeway' => 0,
    'required_claims' => ['iss', 'iat', 'exp', 'nbf', 'sub', 'jti', 'tenant_id'],
    'blacklist_enabled' => true,
    'blacklist_grace_period' => 0,
];
