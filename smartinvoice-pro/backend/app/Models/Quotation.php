<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use SoftDeletes, BelongsToTenant;

    protected $connection = 'mongodb';
    protected $collection = 'quotations';
    protected $guarded   = ['_id'];
    protected $casts = [
        'date'         => 'datetime',
        'valid_until'  => 'datetime',
        'viewed_at'    => 'datetime',
        'items'        => 'array',
        'totals'       => 'array',
        'approval'     => 'array',
        'history'      => 'array',
        'with_gst'     => 'boolean',
        'view_count'   => 'integer',
        'version'      => 'integer',
    ];

    public const STATUS_DRAFT    = 'draft';
    public const STATUS_SENT     = 'sent';
    public const STATUS_VIEWED   = 'viewed';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED  = 'expired';

    public function client()  { return $this->belongsTo(Client::class, 'client_id'); }
    public function invoice() { return $this->belongsTo(Invoice::class, 'invoice_id'); }

    public function isApprovable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_SENT, self::STATUS_VIEWED], true);
    }
}
