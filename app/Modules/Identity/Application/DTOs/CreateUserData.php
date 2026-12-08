<?php

namespace App\Modules\Identity\Application\DTOs;

final readonly class CreateUserData
{
    /**
     * @param  list<int>  $permissionIds
     */
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public string $accessType,
        public ?int $productId,
        public ?int $roleId,
        public array $permissionIds,
        public int $actorId,
    ) {}
}
