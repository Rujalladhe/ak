<?php

namespace Tests\Unit;

use App\Models\Tenant;
use App\Services\Invoice\NumberingService;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class NumberingServiceTest extends TestCase
{
    public function test_generates_sequential_invoice_numbers(): void
    {
        Redis::shouldReceive('incr')->andReturn(1, 2, 3);

        $tenant = new Tenant(['_id' => 'TEN', 'invoice_prefix' => 'ACME/', 'financial_year' => '2025-26']);
        $svc = new NumberingService();

        $this->assertEquals('ACME/2025-26/00001', $svc->nextInvoiceNumber($tenant));
        $this->assertEquals('ACME/2025-26/00002', $svc->nextInvoiceNumber($tenant));
        $this->assertEquals('ACME/2025-26/00003', $svc->nextInvoiceNumber($tenant));
    }

    public function test_current_fy_logic(): void
    {
        $svc = new NumberingService();
        $fy  = $svc->currentFY();
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}$/', $fy);
    }
}
