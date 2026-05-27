<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use MongoDB\Laravel\Eloquent\Model;

class Template extends Model
{
    use BelongsToTenant;

    protected $connection = 'mongodb';
    protected $collection = 'templates';
    protected $guarded   = ['_id'];
    protected $casts = ['variables' => 'array', 'is_default' => 'boolean'];

    public const KIND_INVOICE   = 'invoice';
    public const KIND_EMAIL     = 'email';
    public const KIND_WHATSAPP  = 'whatsapp';
}
