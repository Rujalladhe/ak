<?php

namespace App\Providers;

use App\Events\InvoiceGenerated;
use App\Events\InvoicePaid;
use App\Events\QuotationApproved;
use App\Listeners\AutoConvertQuotationToInvoice;
use App\Listeners\ScheduleDueReminders;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as BaseEvent;

class EventServiceProvider extends BaseEvent
{
    protected $listen = [
        QuotationApproved::class => [
            AutoConvertQuotationToInvoice::class,
        ],
        InvoiceGenerated::class => [
            ScheduleDueReminders::class,
        ],
        InvoicePaid::class => [
            // SendReceiptWhatsappListener::class, ...
        ],
    ];
}
