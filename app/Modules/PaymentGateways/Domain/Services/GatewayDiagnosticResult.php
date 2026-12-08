<?php

namespace App\Modules\PaymentGateways\Domain\Services;

final readonly class GatewayDiagnosticResult
{
    /** @param list<array{key: string, status: string, message: string}> $checks */
    public function __construct(
        public string $status,
        public string $summary,
        public array $checks,
    ) {}

    /** @return array{status: string, summary: string, checks: list<array{key: string, status: string, message: string}>} */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'summary' => $this->summary,
            'checks' => $this->checks,
        ];
    }
}
