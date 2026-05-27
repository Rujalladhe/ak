<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Services\Invoice\InvoiceService;
use App\Services\Tenant\TenantContext;
use Tests\TestCase;

class InvoiceLifecycleTest extends TestCase
{
    public function test_create_then_record_payment_transitions_status(): void
    {
        $tenant = Tenant::create([
            'name' => 'X', 'slug' => 'x-' . uniqid(), 'status' => 'active',
            'gstin' => '29ABCDE1234F2Z5', 'address' => ['state_code' => '29'],
            'invoice_prefix' => 'X/', 'financial_year' => '2025-26', 'currency' => 'INR',
        ]);
        app(TenantContext::class)->set($tenant);

        $client = Client::create([
            'tenant_id' => $tenant->getKey(), 'name' => 'C', 'gstin' => '29XYZAB5678C1Z9',
            'billing_address' => ['state_code' => '29'],
        ]);

        $invoice = app(InvoiceService::class)->create([
            'client_id' => $client->getKey(),
            'items' => [['name'=>'A','qty'=>1,'unit'=>'EA','price'=>1000,'gst_rate'=>18,'hsn'=>'1234']],
        ], $tenant);

        $this->assertEquals(Invoice::STATUS_PENDING, $invoice->status);
        $this->assertEquals(1180, $invoice->totals['grand_total']);
        $this->assertEquals(1180, $invoice->balance);

        app(InvoiceService::class)->markPaid($invoice, 500);
        $invoice->refresh();
        $this->assertEquals(Invoice::STATUS_PARTIAL, $invoice->status);
        $this->assertEquals(680, $invoice->balance);

        app(InvoiceService::class)->markPaid($invoice, 680);
        $invoice->refresh();
        $this->assertEquals(Invoice::STATUS_PAID, $invoice->status);
        $this->assertEquals(0, $invoice->balance);
    }
}
