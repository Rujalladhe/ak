<?php

namespace App\Services\Payment;

use App\Models\Invoice;
use App\Models\WebhookLog;
use Razorpay\Api\Api;

class RazorpayGateway
{
    private Api $api;

    public function __construct()
    {
        $this->api = new Api(env('RAZORPAY_KEY_ID'), env('RAZORPAY_KEY_SECRET'));
    }

    public function createOrder(Invoice $invoice): array
    {
        $order = $this->api->order->create([
            'amount'   => (int) round(($invoice->totals['grand_total'] ?? 0) * 100),
            'currency' => $invoice->currency ?? 'INR',
            'receipt'  => $invoice->number,
            'notes'    => [
                'tenant_id'  => (string) $invoice->tenant_id,
                'invoice_id' => (string) $invoice->getKey(),
            ],
        ]);
        return ['id' => $order['id'], 'key' => env('RAZORPAY_KEY_ID')];
    }

    public function verifySignature(array $payload, string $signature): bool
    {
        $body   = is_string($payload['raw'] ?? null) ? $payload['raw'] : json_encode($payload);
        $hash   = hash_hmac('sha256', $body, env('RAZORPAY_WEBHOOK_SECRET'));
        return hash_equals($hash, $signature);
    }
}
