<?php

namespace App\Services\Payment;

use App\Models\Invoice;
use App\Models\Tenant;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\Storage;

class PaymentQrService
{
    /**
     * Generate a dynamic UPI payment QR for an invoice.
     * The QR encodes a UPI deep-link:
     *   upi://pay?pa=<VPA>&pn=<Name>&tn=<Note>&am=<Amount>&cu=INR&tr=<TxnRef>
     */
    public function generateForInvoice(Invoice $invoice): string
    {
        $tenant = Tenant::query()->find($invoice->tenant_id);
        $vpa    = $tenant?->settings['upi_vpa']         ?? config('services.upi.vpa', env('UPI_VPA'));
        $payee  = $tenant?->settings['upi_payee_name']  ?? config('services.upi.payee', env('UPI_PAYEE_NAME', $tenant->name ?? 'Merchant'));

        $params = http_build_query([
            'pa' => $vpa,
            'pn' => $payee,
            'tn' => "Invoice {$invoice->number}",
            'am' => number_format((float) ($invoice->totals['grand_total'] ?? 0), 2, '.', ''),
            'cu' => 'INR',
            'tr' => $invoice->getKey(),
        ]);
        $uri = "upi://pay?{$params}";

        $result = Builder::create()
            ->writer(new PngWriter())
            ->data($uri)
            ->size(420)
            ->margin(8)
            ->build();

        $path = "pdfs/qr/{$invoice->tenant_id}/{$invoice->getKey()}.png";
        Storage::put($path, $result->getString(), 'private');
        return Storage::url($path);
    }
}
