<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Auth\JwtService;
use App\Services\Auth\OtpService;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private JwtService $jwt,
        private OtpService $otp,
        private TwoFactorService $tfa,
    ) {}

    public function register(Request $r): JsonResponse
    {
        $data = $r->validate([
            'company_name' => 'required|string|max:200',
            'name'         => 'required|string|max:120',
            'email'        => 'required|email',
            'password'     => 'required|string|min:8',
            'mobile'       => 'required|string',
            'gstin'        => 'nullable|string|size:15',
            'pan'          => 'nullable|string|size:10',
        ]);

        if (User::query()->allTenants()->where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages(['email' => 'Email already registered.']);
        }

        $tenant = Tenant::create([
            'name'  => $data['company_name'],
            'slug'  => str(\Illuminate\Support\Str::slug($data['company_name'] . '-' . rand(1000, 9999)))->toString(),
            'gstin' => $data['gstin'] ?? null,
            'pan'   => $data['pan']  ?? null,
            'email' => $data['email'],
            'mobile'=> $data['mobile'],
            'currency' => 'INR',
            'invoice_prefix'   => 'INV/',
            'quotation_prefix' => 'QTN/',
            'receipt_prefix'   => 'RCPT/',
            'status' => Tenant::STATUS_TRIAL,
            'trial_ends_at'    => now()->addDays(14),
            'settings' => [
                'auto_convert_quotation' => true,
                'auto_send_invoice'      => true,
                'admin_approval_required'=> false,
                'default_gst_rate'       => 18,
                'default_due_days'       => 15,
                'reminder_schedule'      => ['-3d', '0d', '+1d', '+3d', 'weekly'],
            ],
        ]);

        $adminRole = Role::query()->firstOrCreate(
            ['tenant_id' => $tenant->getKey(), 'slug' => Role::COMPANY_ADMIN],
            ['label' => 'Company Admin', 'permissions' => ['*']]
        );

        $user = User::create([
            'tenant_id'    => $tenant->getKey(),
            'name'         => $data['name'],
            'email'        => $data['email'],
            'mobile'       => $data['mobile'],
            'password_hash'=> Hash::make($data['password']),
            'role_ids'     => [$adminRole->getKey()],
            'status'       => 'active',
            'email_verified_at' => null,
        ]);

        AuditLog::record('user', $user->getKey(), 'registered');

        return response()->json([
            'tenant' => $tenant,
            'user'   => $user,
            'tokens' => $this->jwt->issue($user, ['device' => $r->userAgent(), 'ip' => $r->ip()]),
        ], 201);
    }

    public function login(Request $r): JsonResponse
    {
        $data = $r->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);
        $user = User::query()->allTenants()->where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password_hash)) {
            throw ValidationException::withMessages(['email' => 'Invalid credentials.']);
        }
        if (($user->status ?? 'active') !== 'active') {
            throw ValidationException::withMessages(['email' => 'Account suspended.']);
        }

        // If 2FA enabled, return a pre-auth challenge
        if (data_get($user->two_factor, 'enabled')) {
            return response()->json([
                '2fa_required' => true,
                'challenge'    => $this->tfa->challenge($user),
            ]);
        }

        $user->last_login_at = now();
        $user->last_login_ip = $r->ip();
        $user->save();
        AuditLog::record('user', $user->getKey(), 'login', ['ip' => $r->ip()], $user->getKey());

        return response()->json([
            'user'   => $user,
            'tokens' => $this->jwt->issue($user, ['device' => $r->userAgent(), 'ip' => $r->ip()]),
        ]);
    }

    public function sendOtp(Request $r): JsonResponse
    {
        $r->validate(['channel' => 'required|in:email,sms', 'target' => 'required']);
        $otp = $this->otp->send($r->channel, $r->target, 'login');
        // TODO dispatch SMS/email — for dev, log it
        logger()->info("OTP for {$r->target}: $otp");
        return response()->json(['ok' => true]);
    }

    public function loginWithOtp(Request $r): JsonResponse
    {
        $data = $r->validate([
            'channel' => 'required|in:email,sms',
            'target'  => 'required',
            'otp'     => 'required|digits:6',
        ]);
        if (!$this->otp->verify($data['channel'], $data['target'], 'login', $data['otp'])) {
            throw ValidationException::withMessages(['otp' => 'Invalid or expired OTP.']);
        }
        $field = $data['channel'] === 'email' ? 'email' : 'mobile';
        $user  = User::query()->allTenants()->where($field, $data['target'])->firstOrFail();
        return response()->json(['user' => $user, 'tokens' => $this->jwt->issue($user)]);
    }

    public function refresh(Request $r): JsonResponse
    {
        $data = $r->validate(['refresh_token' => 'required|string']);
        return response()->json($this->jwt->refresh($data['refresh_token']));
    }

    public function logout(Request $r): JsonResponse
    {
        $jti = $r->attributes->get('jwt')['jti'] ?? null;
        if ($jti) $this->jwt->revoke($jti);
        return response()->json(['ok' => true]);
    }

    public function me(Request $r): JsonResponse
    {
        $uid = $r->attributes->get('user_id');
        $user = User::query()->allTenants()->findOrFail($uid);
        return response()->json($user);
    }

    public function forgotPassword(Request $r): JsonResponse
    {
        $r->validate(['email' => 'required|email']);
        $user = User::query()->allTenants()->where('email', $r->email)->first();
        if ($user) {
            $otp = $this->otp->send('email', $user->email, 'reset');
            logger()->info("Password reset OTP for {$user->email}: $otp");
        }
        // Always 200 — do not leak existence
        return response()->json(['ok' => true]);
    }

    public function resetPassword(Request $r): JsonResponse
    {
        $data = $r->validate([
            'email'    => 'required|email',
            'otp'      => 'required|digits:6',
            'password' => 'required|string|min:8',
        ]);
        if (!$this->otp->verify('email', $data['email'], 'reset', $data['otp'])) {
            throw ValidationException::withMessages(['otp' => 'Invalid or expired OTP.']);
        }
        $user = User::query()->allTenants()->where('email', $data['email'])->firstOrFail();
        $user->password_hash = Hash::make($data['password']);
        $user->save();
        AuditLog::record('user', $user->getKey(), 'password_reset');
        return response()->json(['ok' => true]);
    }
}
