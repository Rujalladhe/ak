<?php

namespace App\Listeners;

use App\Events\QuotationApproved;
use App\Jobs\SendInvoiceEmailJob;
use App\Jobs\SendInvoiceWhatsappJob;
use App\Models\Tenant;
use App\Services\Invoice\InvoiceService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class AutoConvertQuotationToInvoice implements ShouldQueue
{
    public string $queue = 'high';

    public function __construct(private InvoiceService $invoices) {}

    public function handle(QuotationApproved $event): void
    {
        $q = $event->quotation;
        $tenant = Tenant::query()->find($q->tenant_id);
        if (!$tenant) return;

        if (!$tenant->setting('auto_convert_quotation', true)) {
            Log::info('Auto-convert disabled for tenant ' . $tenant->getKey());
            return;
        }
        if ($tenant->setting('admin_approval_required', false)) {
            Log::info('Admin approval pending for quotation ' . $q->getKey());
            return;
        }

        $invoice = $this->invoices->createFromQuotation($q, $tenant);

        if ($tenant->setting('auto_send_invoice', true)) {
            SendInvoiceWhatsappJob::dispatch($invoice->getKey());
            SendInvoiceEmailJob::dispatch($invoice->getKey());
        }
    }
}
