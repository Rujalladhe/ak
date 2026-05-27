<?php

namespace App\Models\Concerns;

use App\Services\Tenant\TenantContext;
use MongoDB\Laravel\Eloquent\Builder;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        // Global scope — every read is automatically tenant-filtered.
        static::addGlobalScope('tenant', function (Builder $q) {
            $tenant = app(TenantContext::class)->id();
            if ($tenant) {
                $q->where('tenant_id', $tenant);
            }
        });

        // Auto-inject tenant_id on create.
        static::creating(function ($model) {
            $tenant = app(TenantContext::class)->id();
            if ($tenant && empty($model->tenant_id)) {
                $model->tenant_id = $tenant;
            }
        });
    }

    public function scopeForTenant(Builder $q, string $tenantId): Builder
    {
        return $q->withoutGlobalScope('tenant')->where('tenant_id', $tenantId);
    }

    public function scopeAllTenants(Builder $q): Builder
    {
        return $q->withoutGlobalScope('tenant');
    }
}
