<?php

namespace App\Services\Payment;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Tenant;
use App\Services\Invoice\NumberingService;
use App\Services\Pdf\PdfService;

class ReceiptService
{
    public function __construct(private NumberingService $numbering, private PdfService $pdf) {}

    public function generate(Invoice $invoice, Payment $payment): Receipt
    {
        $tenant = Tenant::query()->find($invoice->tenant_id);

        $receipt = Receipt::create([
            'tenant_id'  => $invoice->tenant_id,
            'invoice_id' => $invoice->getKey(),
            'payment_id' => $payment->getKey(),
            'number'     => $this->numbering->nextReceiptNumber($tenant),
            'amount'     => $payment->amount,
            'date'       => now(),
            'share_token'=> bin2hex(random_bytes(32)),
        ]);

        $receipt->pdf_url = $this->pdf->renderReceipt($receipt);
        $receipt->save();
        return $receipt;
    }
}
