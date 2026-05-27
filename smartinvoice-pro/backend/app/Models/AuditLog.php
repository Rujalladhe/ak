<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use MongoDB\Laravel\Eloquent\Model;

class AuditLog extends Model
{
    use BelongsToTenant;

    protected $connection = 'mongodb';
    protected $collection = 'audit_logs';
    protected $guarded   = ['_id'];
    public $timestamps = false;

    protected $casts = [
        'diff' => 'array',
        'ts'   => 'datetime',
    ];

    /** Append-only. Block updates. */
    public function save(array $options = [])
    {
        if ($this->exists) {
            throw new \RuntimeException('Audit logs are immutable.');
        }
        $this->ts = $this->ts ?? now();
        return parent::save($options);
    }

    public static function record(string $entity, string $entityId, string $event, array $diff = [], ?string $userId = null): self
    {
        return static::create([
            'entity'    => $entity,
            'entity_id' => $entityId,
            'event'     => $event,
            'diff'      => $diff,
            'user_id'   => $userId ?? optional(auth()->user())->getKey(),
            'ip'        => request()?->ip(),
            'ua'        => request()?->userAgent(),
            'ts'        => now(),
        ]);
    }
}
