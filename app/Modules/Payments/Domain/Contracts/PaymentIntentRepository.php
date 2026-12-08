<?php

namespace App\Modules\Payments\Domain\Contracts;

use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PaymentIntentRepository
{
    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): PaymentIntentRecord;

    public function findByPublicId(int $productId, string $publicId, bool $lock = false): ?PaymentIntentRecord;

    /** @param array<string, mixed> $filters */
    public function paginateForProduct(int $productId, array $filters, int $perPage = 25): LengthAwarePaginator;
}
