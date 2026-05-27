<?php

namespace App\Services\Email;

use App\Models\Template;
use Illuminate\Support\Facades\Mail;

class MailService
{
    public function sendTemplated(string $to, string $key, array $vars, ?string $tenantId = null): void
    {
        $template = Template::query()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('kind', Template::KIND_EMAIL)
            ->where('key', $key)
            ->first();

        if (!$template) {
            // fallback default templates shipped via blade
            Mail::raw("Notification: $key " . json_encode($vars), fn ($m) => $m->to($to)->subject("SmartInvoice — $key"));
            return;
        }

        $subject = $this->interpolate($template->subject ?? "$key", $vars);
        $body    = $this->interpolate($template->body ?? '', $vars);

        Mail::html($body, function ($m) use ($to, $subject) {
            $m->to($to)->subject($subject);
        });
    }

    public function interpolate(string $template, array $vars): string
    {
        return preg_replace_callback('/{{\s*([\w\.]+)\s*}}/', function ($m) use ($vars) {
            return (string) data_get($vars, $m[1], '');
        }, $template);
    }
}
