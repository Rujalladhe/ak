<?php

namespace App\Providers;

use App\Services\Tenant\TenantContext;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn () => new TenantContext());
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\URL::forceScheme(env('FORCE_HTTPS', false) ? 'https' : 'http');
    }
}
