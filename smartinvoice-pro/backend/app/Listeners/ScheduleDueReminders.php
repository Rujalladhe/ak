<?php

namespace App\Listeners;

use App\Events\InvoiceGenerated;
use App\Models\Reminder;
use App\Models\Tenant;

class ScheduleDueReminders
{
    public function handle(InvoiceGenerated $event): void
    {
        $inv    = $event->invoice;
        $tenant = Tenant::query()->find($inv->tenant_id);
        if (!$tenant) return;
        $rules = $tenant->setting('reminder_schedule', ['-3d', '0d', '+1d', '+3d', 'weekly']);

        Reminder::create([
            'tenant_id'  => $inv->tenant_id,
            'invoice_id' => $inv->getKey(),
            'rules'      => array_map(fn ($r) => ['offset' => $r, 'channels' => ['whatsapp', 'email']], $rules),
            'fired'      => [],
            'paused'     => false,
        ]);
    }
}
