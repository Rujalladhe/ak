<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $connection = 'mongodb';
    protected $collection = 'tenants';
    protected $guarded = ['_id'];
    protected $casts = [
        'trial_ends_at' => 'datetime',
        'settings'      => 'array',
        'branding'      => 'array',
        'address'       => 'array',
        'branches'      => 'array',
    ];

    public const STATUS_TRIAL     = 'trial';
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_CANCELLED = 'cancelled';

    public function users()        { return $this->hasMany(User::class, 'tenant_id'); }
    public function clients()      { return $this->hasMany(Client::class, 'tenant_id'); }
    public function products()     { return $this->hasMany(Product::class, 'tenant_id'); }
    public function quotations()   { return $this->hasMany(Quotation::class, 'tenant_id'); }
    public function invoices()     { return $this->hasMany(Invoice::class, 'tenant_id'); }
    public function subscription() { return $this->hasOne(Subscription::class, 'tenant_id'); }

    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_TRIAL], true);
    }

    public function setting(string $key, $default = null)
    {
        return data_get($this->settings ?? [], $key, $default);
    }
}
