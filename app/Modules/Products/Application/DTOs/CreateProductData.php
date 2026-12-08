<?php

namespace App\Modules\Products\Application\DTOs;

final readonly class CreateProductData
{
    public function __construct(
        public string $name,
        public string $code,
        public ?string $description = null,
    ) {}
}
