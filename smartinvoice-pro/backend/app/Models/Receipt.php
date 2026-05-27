<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use MongoDB\Laravel\Eloquent\Model;

class Receipt extends Model
{
    use BelongsToTenant;

    protected $connection = 'mongodb';
    protected $collection = 'receipts';
    protected $guarded   = ['_id'];
    protected $casts = [
        'amount' => 'float',
        'date'   => 'datetime',
    ];

    public function invoice() { return $this->belongsTo(Invoice::class, 'invoice_id'); }
    public function payment() { return $this->belongsTo(Payment::class, 'payment_id'); }
}
