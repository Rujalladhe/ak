<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Redis;

/**
 * Generates & validates short-lived numeric OTPs.
 * Storage: Redis with TTL. Throttled: max 5 attempts / 10min / channel.
 */
class OtpService
{
    public function send(string $channel, string $target, string $purpose = 'login'): string
    {
        $key   = $this->key($channel, $target, $purpose);
        $count = (int) Redis::get($key . ':count');
        if ($count >= 5) {
            throw new \RuntimeException('Too many OTP attempts. Try again later.');
        }

        $otp = (string) random_int(100000, 999999);
        Redis::setex($key, 300, hash('sha256', $otp));   // 5-minute validity
        Redis::incr($key . ':count');
        Redis::expire($key . ':count', 600);
        return $otp;
    }

    public function verify(string $channel, string $target, string $purpose, string $otp): bool
    {
        $key   = $this->key($channel, $target, $purpose);
        $hash  = Redis::get($key);
        if (!$hash) return false;
        if (!hash_equals($hash, hash('sha256', $otp))) return false;
        Redis::del($key, $key . ':count');
        return true;
    }

    private function key(string $channel, string $target, string $purpose): string
    {
        return "otp:$purpose:$channel:" . hash('sha256', $target);
    }
}
