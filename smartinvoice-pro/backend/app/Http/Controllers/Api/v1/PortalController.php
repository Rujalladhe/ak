<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Services\Auth\OtpService;
use App\Services\Quotation\QuotationApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public client-facing portal. No JWT — uses opaque `share_token`.
 */
class PortalController extends Controller
{
    public function __construct(private QuotationApprovalService $approval, private OtpService $otp) {}

    public function viewQuotation(string $token): JsonResponse
    {
        $q = Quotation::query()->allTenants()->where('share_token', $token)->firstOrFail();
        $q->viewed_at = now();
        $q->view_count = (int) ($q->view_count ?? 0) + 1;
        if ($q->status === Quotation::STATUS_SENT) $q->status = Quotation::STATUS_VIEWED;
        $q->save();
        return response()->json($q);
    }

    public function requestApprovalOtp(Request $r, string $token): JsonResponse
    {
        $q = Quotation::query()->allTenants()->where('share_token', $token)->firstOrFail();
        $client = $q->client;
        abort_unless($client && $client->email, 422, 'Client email missing.');
        $otp = $this->otp->send('email', $client->email, 'quote_approve:' . $q->getKey());
        logger()->info("OTP for quotation {$q->getKey()}: $otp");
        return response()->json(['ok' => true]);
    }

    public function approveQuotation(Request $r, string $token): JsonResponse
    {
        $q = Quotation::query()->allTenants()->where('share_token', $token)->firstOrFail();
        $client = $q->client;

        $data = $r->validate([
            'method'        => 'required|in:portal,whatsapp,email,otp',
            'otp'           => 'required_if:method,otp|digits:6',
            'signature_url' => 'nullable|string',
        ]);

        if ($data['method'] === 'otp') {
            if (!$this->otp->verify('email', $client->email, 'quote_approve:' . $q->getKey(), $data['otp'])) {
                abort(422, 'Invalid OTP');
            }
        }

        $this->approval->approve($q, [
            'method'        => $data['method'],
            'otp_verified'  => $data['method'] === 'otp',
            'signature_url' => $data['signature_url'] ?? null,
            'ip'            => $r->ip(),
            'device'        => $r->userAgent(),
        ]);

        return response()->json(['ok' => true, 'quotation' => $q->fresh()]);
    }

    public function viewInvoice(string $token): JsonResponse
    {
        $inv = Invoice::query()->allTenants()->where('share_token', $token)->firstOrFail();
        return response()->json($inv);
    }
}
