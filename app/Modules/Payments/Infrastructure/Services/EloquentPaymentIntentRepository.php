<?php

namespace App\Modules\Payments\Infrastructure\Services;

use App\Modules\Payments\Domain\Contracts\PaymentIntentRepository;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class EloquentPaymentIntentRepository implements PaymentIntentRepository
{
    public function create(array $attributes): PaymentIntentRecord
    {
        return PaymentIntentRecord::query()->create($attributes);
    }

    public function findByPublicId(int $productId, string $publicId, bool $lock = false): ?PaymentIntentRecord
    {
        $query = PaymentIntentRecord::query()->forProduct($productId)->where('public_id', $publicId);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function paginateForProduct(int $productId, array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return PaymentIntentRecord::query()
            ->forProduct($productId)
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['external_reference'] ?? null, fn ($query, string $reference) => $query->where('external_reference', $reference))
            ->latest('id')
            ->paginate(min(max($perPage, 1), 100));
    }
}
