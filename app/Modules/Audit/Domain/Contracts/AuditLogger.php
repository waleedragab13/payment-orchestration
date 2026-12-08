<?php

namespace App\Modules\Audit\Domain\Contracts;

interface AuditLogger
{
    public function record(
        string $action,
        string $subjectType,
        string $subjectId,
        ?int $productId = null,
        array $metadata = [],
        ?int $actorId = null,
    ): void;
}
