<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use MongoDB\Laravel\Eloquent\Model;

class Session extends Model
{
    use BelongsToTenant;

    protected $connection = 'mongodb';
    protected $collection = 'sessions';
    protected $guarded   = ['_id'];
    protected $casts = [
        'created_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];
}
