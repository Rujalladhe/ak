<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Services\Whatsapp\WhatsappService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendInvoiceWhatsappJob implements ShouldQueue
{
    use Dispatchable, Queueable, InteractsWithQueue, SerializesModels;

    public string $queue = 'whatsapp';
    public int $tries = 5;
    public int $backoff = 30;

    public function __construct(public string $invoiceId) {}

    public function handle(WhatsappService $wa): void
    {
        $invoice = Invoice::query()->allTenants()->find($this->invoiceId);
        if (!$invoice) return;
        $client = $invoice->client;
        if (!$client?->mobile) return;

        $wa->sendTemplate($client->mobile, 'invoice_generated', [
            ['type' => 'body', 'parameters' => [
                ['type' => 'text', 'text' => $client->name],
                ['type' => 'text', 'text' => $invoice->number],
                ['type' => 'text', 'text' => number_format($invoice->totals['grand_total'], 2)],
                ['type' => 'text', 'text' => optional($invoice->due_date)->format('d M Y') ?? ''],
            ]],
            ['type' => 'button', 'sub_type' => 'url', 'index' => 0,
             'parameters' => [['type' => 'text', 'text' => $invoice->share_token]]],
        ]);

        if ($invoice->pdf_url) {
            $wa->sendDocument(
                $client->mobile,
                url($invoice->pdf_url),
                "Invoice {$invoice->number}",
                "invoice-{$invoice->number}.pdf"
            );
        }
    }
}
