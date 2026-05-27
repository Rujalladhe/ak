<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class WebhookLog extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'webhook_logs';
    protected $guarded   = ['_id'];
    protected $casts = ['payload' => 'array'];
}
