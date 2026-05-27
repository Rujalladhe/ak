<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use MongoDB\Laravel\Eloquent\Model;

class Reminder extends Model
{
    use BelongsToTenant;
    protected $connection = 'mongodb';
    protected $collection = 'reminders';
    protected $guarded   = ['_id'];
    protected $casts = ['rules' => 'array', 'fired' => 'array', 'paused' => 'boolean'];
}
