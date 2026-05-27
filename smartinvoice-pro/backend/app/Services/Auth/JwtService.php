<?php

namespace App\Services\Auth;

use App\Models\Session;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Redis;

/**
 * JWT token issuer / verifier with:
 *  - tenant_id claim
 *  - jti tracked in `sessions` collection
 *  - refresh-token rotation
 *  - revocation list in Redis (blacklist key: revoked_jti:{jti})
 */
class JwtService
{
    public function issue(User $user, array $deviceMeta = []): array
    {
        $jti   = (string) Str::uuid();
        $now   = time();
        $exp   = $now + (int) config('jwt.ttl', 15) * 60;

        $payload = array_merge([
            'iss' => config('app.url'),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $exp,
            'sub' => (string) $user->getKey(),
            'jti' => $jti,
            'tenant_id' => $user->tenant_id,
        ], $user->getJWTCustomClaims());

        $access = JWT::encode($payload, config('jwt.secret'), config('jwt.algo'));

        // refresh token — opaque random + stored hashed in Redis
        $refresh = bin2hex(random_bytes(48));
        Redis::setex("refresh_token:" . hash('sha256', $refresh), config('jwt.refresh_ttl') * 60,
            json_encode(['uid' => (string) $user->getKey(), 'tenant_id' => $user->tenant_id, 'jti' => $jti])
        );

        Session::create([
            'tenant_id'  => $user->tenant_id,
            'user_id'    => $user->getKey(),
            'jti'        => $jti,
            'device'     => $deviceMeta['device'] ?? null,
            'ip'         => $deviceMeta['ip'] ?? request()?->ip(),
            'geo'        => $deviceMeta['geo'] ?? null,
            'created_at' => now(),
            'expires_at' => now()->addMinutes(config('jwt.refresh_ttl')),
        ]);

        return [
            'access_token'  => $access,
            'refresh_token' => $refresh,
            'token_type'    => 'Bearer',
            'expires_in'    => config('jwt.ttl') * 60,
        ];
    }

    public function decode(string $token): array
    {
        $decoded = JWT::decode($token, new Key(config('jwt.secret'), config('jwt.algo')));
        $payload = (array) $decoded;

        if (Redis::exists("revoked_jti:" . ($payload['jti'] ?? ''))) {
            throw new \RuntimeException('Token revoked');
        }
        return $payload;
    }

    public function refresh(string $refreshToken): array
    {
        $hash = hash('sha256', $refreshToken);
        $raw  = Redis::get("refresh_token:$hash");
        if (!$raw) throw new \RuntimeException('Invalid refresh token');

        $data = json_decode($raw, true);
        $user = User::query()->allTenants()->find($data['uid']);
        if (!$user) throw new \RuntimeException('User not found');

        // rotate — delete old, issue new
        Redis::del("refresh_token:$hash");
        // revoke old access
        Redis::setex("revoked_jti:" . $data['jti'], config('jwt.ttl') * 60, '1');

        return $this->issue($user);
    }

    public function revoke(string $jti, int $ttlMinutes = 0): void
    {
        Redis::setex("revoked_jti:$jti", max(60, $ttlMinutes * 60), '1');
        Session::where('jti', $jti)->update(['revoked_at' => now()]);
    }
}
