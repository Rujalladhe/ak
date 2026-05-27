<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    public function __construct(private Google2FA $g2fa) {}

    public function enrol(User $user): array
    {
        $secret = $this->g2fa->generateSecretKey();
        $codes  = collect(range(1, 8))->map(fn () => bin2hex(random_bytes(4)))->all();

        $user->two_factor = [
            'enabled'        => false,         // becomes true after first verify
            'secret'         => Crypt::encryptString($secret),
            'recovery_codes' => array_map(fn ($c) => Crypt::encryptString($c), $codes),
        ];
        $user->save();

        $qrText = $this->g2fa->getQRCodeUrl(config('app.name'), $user->email, $secret);
        return ['secret' => $secret, 'recovery_codes' => $codes, 'qr_url' => $qrText];
    }

    public function verify(User $user, string $otp): bool
    {
        $secret = Crypt::decryptString($user->two_factor['secret'] ?? '');
        $ok     = $this->g2fa->verifyKey($secret, $otp);
        if ($ok && empty($user->two_factor['enabled'])) {
            $tf = $user->two_factor;
            $tf['enabled'] = true;
            $user->two_factor = $tf;
            $user->save();
        }
        return $ok;
    }

    public function challenge(User $user): string
    {
        return bin2hex(random_bytes(16)); // opaque challenge, paired with TOTP verify
    }
}
