<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Services\Email\MailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendInvoiceEmailJob implements ShouldQueue
{
    use Dispatchable, Queueable, InteractsWithQueue, SerializesModels;

    public string $queue = 'email';
    public int $tries = 3;

    public function __construct(public string $invoiceId) {}

    public function handle(MailService $mail): void
    {
        $invoice = Invoice::query()->allTenants()->find($this->invoiceId);
        if (!$invoice) return;
        $client = $invoice->client;
        if (!$client?->email) return;

        $mail->sendTemplated($client->email, 'invoice_generated', [
            'client_name' => $client->name,
            'invoice_no'  => $invoice->number,
            'amount'      => number_format($invoice->totals['grand_total'], 2),
            'due_date'    => optional($invoice->due_date)->format('d M Y'),
            'pdf'         => url($invoice->pdf_url ?? '#'),
            'payment_link'=> $invoice->payment_link,
        ], $invoice->tenant_id);
    }
}
