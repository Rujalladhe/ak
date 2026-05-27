<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes, BelongsToTenant;

    protected $connection = 'mongodb';
    protected $collection = 'invoices';
    protected $guarded   = ['_id'];
    protected $casts = [
        'date'         => 'datetime',
        'due_date'     => 'datetime',
        'with_gst'     => 'boolean',
        'reverse_charge' => 'boolean',
        'items'        => 'array',
        'totals'       => 'array',
        'tax_summary'  => 'array',
        'audit'        => 'array',
        'credit_notes' => 'array',
        'recurring'    => 'array',
        'paid_amount'  => 'float',
        'balance'      => 'float',
        'reminders_paused' => 'boolean',
    ];

    public const STATUS_DRAFT     = 'draft';
    public const STATUS_PENDING   = 'pending';
    public const STATUS_PARTIAL   = 'partial';
    public const STATUS_PAID      = 'paid';
    public const STATUS_OVERDUE   = 'overdue';
    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_B2B          = 'b2b';
    public const TYPE_B2C          = 'b2c';
    public const TYPE_EXPORT       = 'export';
    public const TYPE_WITHOUT_GST  = 'without_gst';

    public function client()    { return $this->belongsTo(Client::class, 'client_id'); }
    public function quotation() { return $this->belongsTo(Quotation::class, 'quotation_id'); }
    public function payments()  { return $this->hasMany(Payment::class, 'invoice_id'); }
    public function receipts()  { return $this->hasMany(Receipt::class, 'invoice_id'); }

    public function isPaid(): bool { return $this->status === self::STATUS_PAID; }

    public function pushAudit(string $event, ?string $userId = null, array $extra = []): void
    {
        $audit = $this->audit ?? [];
        $audit[] = array_merge([
            'event' => $event, 'by' => $userId, 'ts' => now()->toIso8601String(),
            'ip' => request()->ip(),
        ], $extra);
        $this->audit = $audit;
    }
}
