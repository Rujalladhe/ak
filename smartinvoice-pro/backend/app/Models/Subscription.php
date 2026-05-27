<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use MongoDB\Laravel\Eloquent\Model;

class Subscription extends Model
{
    use BelongsToTenant;

    protected $connection = 'mongodb';
    protected $collection = 'subscriptions';
    protected $guarded   = ['_id'];
    protected $casts = [
        'current_period_start' => 'datetime',
        'current_period_end'   => 'datetime',
        'trial_ends_at'        => 'datetime',
    ];

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'trial'], true)
            && (!$this->current_period_end || $this->current_period_end->isFuture());
    }
}
