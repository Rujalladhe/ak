<?php

namespace App\Services\Tenant;

use App\Models\Tenant;

class TenantContext
{
    protected ?Tenant $tenant = null;

    public function set(Tenant $tenant): self
    {
        $this->tenant = $tenant;
        return $this;
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?string
    {
        return $this->tenant?->getKey();
    }

    public function clear(): void
    {
        $this->tenant = null;
    }

    public function require(): Tenant
    {
        abort_unless($this->tenant, 401, 'Tenant context missing.');
        return $this->tenant;
    }
}
