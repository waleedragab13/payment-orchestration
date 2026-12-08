<?php

namespace App\Modules\AccessControl\Domain\Services;

final class ProductContext
{
    private ?int $productId = null;

    public function set(int $productId): void
    {
        $this->productId = $productId;
    }

    public function id(): ?int
    {
        return $this->productId;
    }

    public function requireId(): int
    {
        return $this->productId ?? throw new \LogicException('A product context is required.');
    }

    public function clear(): void
    {
        $this->productId = null;
    }
}
