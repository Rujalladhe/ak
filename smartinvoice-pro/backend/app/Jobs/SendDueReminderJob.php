<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Models\Reminder;
use App\Services\Email\MailService;
use App\Services\Whatsapp\WhatsappService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendDueReminderJob implements ShouldQueue
{
    use Dispatchable, Queueable, InteractsWithQueue, SerializesModels;

    public string $queue = 'reminders';

    public function __construct(public string $reminderId, public string $offset) {}

    public function handle(WhatsappService $wa, MailService $mail): void
    {
        $reminder = Reminder::query()->allTenants()->find($this->reminderId);
        if (!$reminder || $reminder->paused) return;
        $invoice = Invoice::query()->allTenants()->find($reminder->invoice_id);
        if (!$invoice || in_array($invoice->status, [Invoice::STATUS_PAID, Invoice::STATUS_CANCELLED], true)) return;

        $client = $invoice->client;
        if ($client?->mobile) {
            $wa->sendTemplate($client->mobile, 'invoice_due_reminder', [
                ['type' => 'body', 'parameters' => [
                    ['type' => 'text', 'text' => $client->name],
                    ['type' => 'text', 'text' => $invoice->number],
                    ['type' => 'text', 'text' => number_format($invoice->balance, 2)],
                    ['type' => 'text', 'text' => $this->offset],
                ]],
            ]);
        }
        if ($client?->email) {
            $mail->sendTemplated($client->email, 'invoice_due_reminder', [
                'client_name' => $client->name,
                'invoice_no'  => $invoice->number,
                'amount'      => number_format($invoice->balance, 2),
                'offset'      => $this->offset,
                'pdf'         => url($invoice->pdf_url ?? '#'),
            ], $invoice->tenant_id);
        }

        $fired = $reminder->fired ?? [];
        $fired[] = ['offset' => $this->offset, 'ts' => now()->toIso8601String(), 'ok' => true];
        $reminder->fired = $fired;
        $reminder->save();
    }
}
