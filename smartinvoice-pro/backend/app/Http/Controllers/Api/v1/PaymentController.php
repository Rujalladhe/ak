<?php

namespace App\Http\Controllers\Api\v1;

use App\Events\InvoicePaid;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Invoice\InvoiceService;
use App\Services\Payment\ReceiptService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        private InvoiceService $invoices,
        private ReceiptService $receipts,
        private TenantContext $ctx,
    ) {}

    public function index(Request $r): JsonResponse
    {
        $q = Payment::query()->orderByDesc('paid_at');
        if ($i = $r->string('invoice_id')) $q->where('invoice_id', $i);
        if ($status = $r->string('status')) $q->where('status', $status);
        return response()->json($q->paginate((int) $r->input('per_page', 20)));
    }

    public function record(Request $r): JsonResponse
    {
        $data = $r->validate([
            'invoice_id' => 'required|string',
            'amount'     => 'required|numeric|min:0.01',
            'method'     => 'required|in:upi,razorpay,stripe,bank,cash',
            'utr'        => 'nullable|string',
            'provider_ref' => 'nullable|string',
        ]);

        $invoice = Invoice::query()->findOrFail($data['invoice_id']);
        if ($data['amount'] > ($invoice->balance ?? PHP_INT_MAX)) {
            abort(422, 'Amount exceeds outstanding balance.');
        }

        $payment = Payment::create(array_merge($data, [
            'tenant_id' => $this->ctx->require()->getKey(),
            'status'    => Payment::STATUS_SUCCESS,
            'paid_at'   => now(),
        ]));

        $this->invoices->markPaid($invoice, (float) $data['amount']);
        $receipt = $this->receipts->generate($invoice, $payment);
        $payment->receipt_id = $receipt->getKey();
        $payment->save();

        event(new InvoicePaid($invoice->fresh(), $payment));
        return response()->json(['payment' => $payment, 'receipt' => $receipt], 201);
    }
}
