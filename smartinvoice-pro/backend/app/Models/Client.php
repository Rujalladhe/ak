<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;

class Client extends Model
{
    use SoftDeletes, BelongsToTenant;

    protected $connection = 'mongodb';
    protected $collection = 'clients';
    protected $guarded   = ['_id'];
    protected $casts = [
        'billing_address'  => 'array',
        'shipping_address' => 'array',
        'tags'             => 'array',
        'stats'            => 'array',
        'balance_outstanding' => 'float',
    ];

    public function invoices()   { return $this->hasMany(Invoice::class, 'client_id'); }
    public function quotations() { return $this->hasMany(Quotation::class, 'client_id'); }
}
