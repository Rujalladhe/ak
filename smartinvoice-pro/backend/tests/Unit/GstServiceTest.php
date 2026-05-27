<?php

namespace Tests\Unit;

use App\Models\Client;
use App\Models\Tenant;
use App\Services\Gst\GstService;
use Tests\TestCase;

class GstServiceTest extends TestCase
{
    private GstService $gst;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gst = new GstService();
    }

    public function test_validates_gstin_correctly(): void
    {
        $this->assertTrue($this->gst->validateGstin('29ABCDE1234F2Z5'));
        $this->assertFalse($this->gst->validateGstin('INVALID'));
        $this->assertFalse($this->gst->validateGstin('29ABCDE1234F2Z')); // 14 chars
    }

    public function test_validates_pan_correctly(): void
    {
        $this->assertTrue($this->gst->validatePan('ABCDE1234F'));
        $this->assertFalse($this->gst->validatePan('abcde1234f'));   // lowercase
        $this->assertFalse($this->gst->validatePan('ABCDE12345'));  // missing trailing letter
    }

    public function test_intra_state_computes_cgst_and_sgst(): void
    {
        $tenant = new Tenant(['gstin' => '29ABCDE1234F2Z5', 'address' => ['state_code' => '29']]);
        $client = new Client(['gstin' => '29XYZAB5678C1Z9', 'billing_address' => ['state_code' => '29']]);

        $r = $this->gst->compute([
            ['name'=>'Widget','qty'=>2,'unit'=>'PCS','price'=>500,'discount'=>0,'gst_rate'=>18,'hsn'=>'9988']
        ], $tenant, $client);

        $this->assertFalse($r['is_inter_state']);
        $this->assertEquals(1000.00, $r['totals']['taxable']);
        $this->assertEquals(90.00,   $r['totals']['cgst']);
        $this->assertEquals(90.00,   $r['totals']['sgst']);
        $this->assertEquals(0.00,    $r['totals']['igst']);
        $this->assertEquals(1180,    $r['totals']['grand_total']);
    }

    public function test_inter_state_computes_igst(): void
    {
        $tenant = new Tenant(['gstin' => '29ABCDE1234F2Z5', 'address' => ['state_code' => '29']]);
        $client = new Client(['gstin' => '07XYZAB5678C1Z9', 'billing_address' => ['state_code' => '07']]);

        $r = $this->gst->compute([
            ['name'=>'Widget','qty'=>1,'unit'=>'PCS','price'=>1000,'discount'=>0,'gst_rate'=>18,'hsn'=>'9988']
        ], $tenant, $client);

        $this->assertTrue($r['is_inter_state']);
        $this->assertEquals(180.00, $r['totals']['igst']);
        $this->assertEquals(0.00,   $r['totals']['cgst']);
        $this->assertEquals(0.00,   $r['totals']['sgst']);
        $this->assertEquals(1180,   $r['totals']['grand_total']);
    }

    public function test_zero_gst_when_without_gst_flag(): void
    {
        $tenant = new Tenant(['address' => ['state_code' => '29']]);
        $client = new Client(['billing_address' => ['state_code' => '29']]);
        $r = $this->gst->compute([
            ['name'=>'Service','qty'=>1,'unit'=>'EA','price'=>1000,'discount'=>0,'gst_rate'=>18]
        ], $tenant, $client, withGst: false);
        $this->assertEquals(0, $r['totals']['cgst']);
        $this->assertEquals(0, $r['totals']['sgst']);
        $this->assertEquals(0, $r['totals']['igst']);
        $this->assertEquals(1000, $r['totals']['grand_total']);
    }

    public function test_discount_applies_before_tax(): void
    {
        $tenant = new Tenant(['address' => ['state_code' => '29']]);
        $client = new Client(['billing_address' => ['state_code' => '29']]);
        $r = $this->gst->compute([
            ['name'=>'X','qty'=>2,'unit'=>'PCS','price'=>500,'discount'=>100,'gst_rate'=>18,'hsn'=>'1']
        ], $tenant, $client);
        // taxable = 1000 - 100 = 900; 18% = 162; grand = 1062 round → 1062
        $this->assertEquals(900,  $r['totals']['taxable']);
        $this->assertEquals(81,   $r['totals']['cgst']);
        $this->assertEquals(81,   $r['totals']['sgst']);
        $this->assertEquals(1062, $r['totals']['grand_total']);
    }

    public function test_hsn_summary_aggregates(): void
    {
        $tenant = new Tenant(['address' => ['state_code' => '29']]);
        $client = new Client(['billing_address' => ['state_code' => '29']]);
        $r = $this->gst->compute([
            ['name'=>'A','qty'=>1,'unit'=>'PCS','price'=>1000,'discount'=>0,'gst_rate'=>18,'hsn'=>'1234'],
            ['name'=>'B','qty'=>1,'unit'=>'PCS','price'=>500, 'discount'=>0,'gst_rate'=>18,'hsn'=>'1234'],
        ], $tenant, $client);

        $this->assertCount(1, $r['tax_summary']);
        $this->assertEquals(1500, $r['tax_summary'][0]['taxable']);
    }
}
