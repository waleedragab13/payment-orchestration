<?php

namespace App\Modules\Identity\Presentation\Console;

use App\Modules\Identity\Application\UseCases\BootstrapSuperAdmin;
use Illuminate\Console\Command;

final class BootstrapSuperAdminCommand extends Command
{
    protected $signature = 'identity:bootstrap-super-admin {email} {--name=}';

    protected $description = 'Create or refresh the protected global Super Admin account.';

    public function handle(BootstrapSuperAdmin $bootstrap): int
    {
        $email = strtolower((string) $this->argument('email'));
        $name = (string) ($this->option('name') ?: $this->ask('Name'));
        $password = $this->secret('Password');
        $confirmation = $this->secret('Confirm password');

        if ($password === null || $password !== $confirmation || strlen($password) < 12) {
            $this->error('Password must be confirmed and contain at least 12 characters.');

            return self::FAILURE;
        }

        $user = $bootstrap->execute($email, $name, $password);
        $this->info("Super Admin ready: {$user->email}");

        return self::SUCCESS;
    }
}
