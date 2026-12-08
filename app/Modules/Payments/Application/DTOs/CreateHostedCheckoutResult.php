<?php

namespace App\Modules\Payments\Application\DTOs;

final readonly class CreateHostedCheckoutResult
{
    /** @param array<string, mixed> $data */
    public function __construct(public array $data, public bool $replayed = false) {}
}
