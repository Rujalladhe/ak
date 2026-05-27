<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes, BelongsToTenant;

    protected $connection = 'mongodb';
    protected $collection = 'products';
    protected $guarded   = ['_id'];
    protected $casts = [
        'variants'    => 'array',
        'price'       => 'float',
        'gst_rate'    => 'float',
        'is_service'  => 'boolean',
        'track_stock' => 'boolean',
        'stock'       => 'integer',
    ];
}
