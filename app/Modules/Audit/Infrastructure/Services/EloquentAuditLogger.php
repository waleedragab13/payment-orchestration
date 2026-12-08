<?php

namespace App\Modules\Audit\Infrastructure\Services;

use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Audit\Infrastructure\Persistence\Eloquent\AuditLog;
use Illuminate\Http\Request;

final class EloquentAuditLogger implements AuditLogger
{
    public function record(
        string $action,
        string $subjectType,
        string $subjectId,
        ?int $productId = null,
        array $metadata = [],
        ?int $actorId = null,
    ): void {
        $request = app()->bound('request') ? app(Request::class) : null;

        AuditLog::query()->create([
            'actor_id' => $actorId ?? $request?->user()?->getAuthIdentifier(),
            'product_id' => $productId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'correlation_id' => $request?->header('X-Correlation-Id'),
            'request_id' => $request?->header('X-Request-Id'),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
