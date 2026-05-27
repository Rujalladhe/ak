<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Plan extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'plans';
    protected $guarded   = ['_id'];
    protected $casts = ['limits' => 'array', 'price_inr_mo' => 'integer'];

    public const STARTER     = 'starter';
    public const PROFESSIONAL = 'professional';
    public const ENTERPRISE  = 'enterprise';
}
