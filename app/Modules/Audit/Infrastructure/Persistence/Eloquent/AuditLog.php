<?php

namespace App\Modules\Audit\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_id', 'product_id', 'action', 'subject_type', 'subject_id',
        'correlation_id', 'request_id', 'ip_address', 'user_agent',
        'metadata', 'before_values', 'after_values', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'before_values' => 'array',
            'after_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new \LogicException('Audit logs are append-only.'));
        static::deleting(fn (): never => throw new \LogicException('Audit logs are append-only.'));
    }
}
