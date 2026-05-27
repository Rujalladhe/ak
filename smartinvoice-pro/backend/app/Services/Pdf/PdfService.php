<?php

namespace App\Services\Pdf;

use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\Receipt;
use App\Models\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class PdfService
{
    public function renderInvoice(Invoice $invoice): string
    {
        $tenant = Tenant::query()->find($invoice->tenant_id);
        $client = $invoice->client;
        $template = $invoice->template_id
            ? (\App\Models\Template::query()->find($invoice->template_id)?->blade_view ?? 'invoices.templates.minimal_white')
            : 'invoices.templates.minimal_white';

        $pdf = Pdf::loadView($template, [
            'invoice' => $invoice, 'tenant' => $tenant, 'client' => $client,
        ])->setPaper('a4');

        $path = "pdfs/invoices/{$invoice->tenant_id}/{$invoice->getKey()}.pdf";
        Storage::put($path, $pdf->output(), 'private');
        return Storage::url($path);
    }

    public function renderQuotation(Quotation $q): string
    {
        $tenant = Tenant::query()->find($q->tenant_id);
        $client = $q->client;
        $pdf = Pdf::loadView('quotations.templates.minimal_white', [
            'quotation' => $q, 'tenant' => $tenant, 'client' => $client,
        ])->setPaper('a4');
        $path = "pdfs/quotations/{$q->tenant_id}/{$q->getKey()}.pdf";
        Storage::put($path, $pdf->output(), 'private');
        return Storage::url($path);
    }

    public function renderReceipt(Receipt $r): string
    {
        $tenant = Tenant::query()->find($r->tenant_id);
        $invoice = $r->invoice;
        $pdf = Pdf::loadView('receipts.default', [
            'receipt' => $r, 'tenant' => $tenant, 'invoice' => $invoice,
        ])->setPaper('a4');
        $path = "pdfs/receipts/{$r->tenant_id}/{$r->getKey()}.pdf";
        Storage::put($path, $pdf->output(), 'private');
        return Storage::url($path);
    }
}
