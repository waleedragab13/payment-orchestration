<?php

namespace App\Modules\Identity\Application\UseCases;

use App\Models\User;
use App\Modules\Audit\Domain\Contracts\AuditLogger;

final class UpdateUser
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(User $user, string $name, string $email, ?string $password, int $actorId): User
    {
        $user->fill(['name' => $name, 'email' => strtolower($email)]);
        if ($password !== null && $password !== '') {
            $user->password = $password;
        }
        $user->save();
        $this->audit->record('user.updated', 'user', (string) $user->getKey(), null, [], $actorId);

        return $user->refresh();
    }
}
