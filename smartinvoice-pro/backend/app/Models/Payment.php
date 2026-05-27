<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use MongoDB\Laravel\Eloquent\Model;

class Payment extends Model
{
    use BelongsToTenant;

    protected $connection = 'mongodb';
    protected $collection = 'payments';
    protected $guarded   = ['_id'];
    protected $casts = [
        'amount'        => 'float',
        'paid_at'       => 'datetime',
        'reconciled_at' => 'datetime',
        'raw'           => 'array',
    ];

    public const STATUS_INITIATED = 'initiated';
    public const STATUS_SUCCESS   = 'success';
    public const STATUS_FAILED    = 'failed';
    public const STATUS_REFUNDED  = 'refunded';

    public function invoice() { return $this->belongsTo(Invoice::class, 'invoice_id'); }
    public function receipt() { return $this->belongsTo(Receipt::class, 'receipt_id'); }
}
