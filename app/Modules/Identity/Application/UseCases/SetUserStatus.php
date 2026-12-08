<?php

namespace App\Modules\Identity\Application\UseCases;

use App\Models\User;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use Illuminate\Validation\ValidationException;

final class SetUserStatus
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(User $user, bool $active, int $actorId): User
    {
        if (! $active && $user->isLastActiveGlobalSuperAdmin()) {
            throw ValidationException::withMessages(['user' => 'The last active Super Admin cannot be disabled.']);
        }
        $user->forceFill(['is_active' => $active])->save();
        $this->audit->record('user.status_changed', 'user', (string) $user->getKey(), null, ['is_active' => $active], $actorId);

        return $user->refresh();
    }
}
