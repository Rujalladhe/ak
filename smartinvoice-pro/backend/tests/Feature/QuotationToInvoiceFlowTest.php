<?php

namespace Tests\Feature;

use App\Events\QuotationApproved;
use App\Listeners\AutoConvertQuotationToInvoice;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\Tenant;
use App\Services\Invoice\InvoiceService;
use App\Services\Tenant\TenantContext;
use Tests\TestCase;

class QuotationToInvoiceFlowTest extends TestCase
{
    public function test_approving_quotation_auto_creates_invoice(): void
    {
        $tenant = Tenant::create([
            'name' => 'Acme', 'slug' => 'acme-' . uniqid(),
            'gstin' => '29ABCDE1234F2Z5', 'address' => ['state_code' => '29'],
            'currency' => 'INR', 'invoice_prefix' => 'ACME/', 'financial_year' => '2025-26',
            'status' => 'active',
            'settings' => ['auto_convert_quotation' => true, 'auto_send_invoice' => false, 'default_due_days' => 15],
        ]);
        app(TenantContext::class)->set($tenant);

        $client = Client::create([
            'tenant_id' => $tenant->getKey(), 'name' => 'Beta Co',
            'gstin' => '29XYZAB5678C1Z9', 'billing_address' => ['state_code' => '29'],
        ]);

        $quotation = Quotation::create([
            'tenant_id'   => $tenant->getKey(),
            'client_id'   => $client->getKey(),
            'number'      => 'QTN/TEST/1',
            'status'      => Quotation::STATUS_SENT,
            'with_gst'    => true,
            'date'        => now(),
            'valid_until' => now()->addDays(30),
            'items' => [[
                'name' => 'Widget', 'qty' => 2, 'unit' => 'PCS', 'price' => 500,
                'discount' => 0, 'gst_rate' => 18, 'hsn' => '9988',
                'taxable' => 1000, 'cgst' => 90, 'sgst' => 90, 'igst' => 0, 'total' => 1180,
            ]],
            'totals' => ['subtotal' => 1000, 'discount' => 0, 'taxable' => 1000,
                         'cgst' => 90, 'sgst' => 90, 'igst' => 0, 'round_off' => 0, 'grand_total' => 1180],
            'share_token' => bin2hex(random_bytes(32)),
        ]);

        // mark approved manually + run the listener directly (sync queue)
        $quotation->status = Quotation::STATUS_APPROVED;
        $quotation->save();
        $listener = app(AutoConvertQuotationToInvoice::class);
        $listener->handle(new QuotationApproved($quotation));

        $quotation->refresh();
        $this->assertNotNull($quotation->invoice_id, 'Quotation should have an invoice_id after auto-convert.');

        $invoice = Invoice::query()->find($quotation->invoice_id);
        $this->assertNotNull($invoice);
        $this->assertEquals(Invoice::STATUS_PENDING, $invoice->status);
        $this->assertEquals(1180, $invoice->totals['grand_total']);
        $this->assertStringStartsWith('ACME/2025-26/', $invoice->number);
    }
}
