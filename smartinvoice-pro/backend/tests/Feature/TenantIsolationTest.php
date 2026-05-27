<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Tenant;
use App\Services\Tenant\TenantContext;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    public function test_global_scope_filters_by_tenant(): void
    {
        $a = Tenant::create(['name' => 'A', 'slug' => 'a-' . uniqid(), 'status' => 'active']);
        $b = Tenant::create(['name' => 'B', 'slug' => 'b-' . uniqid(), 'status' => 'active']);

        app(TenantContext::class)->set($a);
        Client::create(['tenant_id' => $a->getKey(), 'name' => 'A-client']);

        app(TenantContext::class)->set($b);
        Client::create(['tenant_id' => $b->getKey(), 'name' => 'B-client']);

        // currently bound to B
        $this->assertCount(1, Client::all());
        $this->assertEquals('B-client', Client::first()->name);

        // switch
        app(TenantContext::class)->set($a);
        $this->assertCount(1, Client::all());
        $this->assertEquals('A-client', Client::first()->name);

        // allTenants bypasses scope
        $this->assertCount(2, Client::query()->allTenants()->get());
    }
}
