<?php

namespace App\Http\Controllers\Api\v1;

use App\Events\InvoicePaid;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\WebhookLog;
use App\Services\Invoice\InvoiceService;
use App\Services\Payment\RazorpayGateway;
use App\Services\Payment\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __construct(
        private InvoiceService $invoices,
        private ReceiptService $receipts,
    ) {}

    public function razorpay(Request $r, RazorpayGateway $rzp): JsonResponse
    {
        $raw       = $r->getContent();
        $signature = $r->header('X-Razorpay-Signature', '');

        if (!$rzp->verifySignature(['raw' => $raw], $signature)) {
            return response()->json(['error' => 'signature_mismatch'], 400);
        }

        $payload = $r->all();
        WebhookLog::create(['provider' => 'razorpay', 'event' => $payload['event'] ?? '', 'payload' => $payload]);

        $event = $payload['event'] ?? '';
        if (in_array($event, ['payment.captured', 'order.paid'], true)) {
            $entity   = $payload['payload']['payment']['entity'] ?? null;
            $invoiceId = $entity['notes']['invoice_id'] ?? null;
            if ($invoiceId) {
                $invoice = Invoice::query()->allTenants()->find($invoiceId);
                if ($invoice) {
                    $amount = ($entity['amount'] ?? 0) / 100;
                    $payment = Payment::create([
                        'tenant_id'    => $invoice->tenant_id,
                        'invoice_id'   => $invoice->getKey(),
                        'amount'       => $amount,
                        'currency'     => 'INR',
                        'method'       => 'razorpay',
                        'provider_ref' => $entity['id'] ?? null,
                        'utr'          => $entity['acquirer_data']['rrn'] ?? null,
                        'status'       => Payment::STATUS_SUCCESS,
                        'paid_at'      => now(),
                        'raw'          => $entity,
                    ]);
                    $this->invoices->markPaid($invoice, $amount);
                    $receipt = $this->receipts->generate($invoice, $payment);
                    $payment->receipt_id = $receipt->getKey();
                    $payment->save();
                    event(new InvoicePaid($invoice->fresh(), $payment));
                }
            }
        }
        return response()->json(['ok' => true]);
    }

    public function whatsapp(Request $r): JsonResponse
    {
        WebhookLog::create(['provider' => 'whatsapp', 'event' => 'inbound', 'payload' => $r->all()]);
        // delivery / read receipts → update message_logs
        return response()->json(['ok' => true]);
    }
}
