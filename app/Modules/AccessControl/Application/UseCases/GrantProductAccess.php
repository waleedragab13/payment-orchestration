<?php

namespace App\Modules\AccessControl\Application\UseCases;

use App\Models\User;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Support\Facades\DB;

final class GrantProductAccess
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(User $user, Product $product, ?int $assignedBy): void
    {
        DB::transaction(function () use ($user, $product, $assignedBy): void {
            $user->products()->syncWithoutDetaching([
                $product->getKey() => ['assigned_by' => $assignedBy, 'status' => 'active'],
            ]);

            $this->audit->record('membership.granted', 'product', (string) $product->getKey(), $product->getKey(), [
                'user_id' => $user->getKey(),
            ], $assignedBy);
        });
    }
}
