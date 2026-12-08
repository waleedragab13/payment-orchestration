<?php

namespace App\Modules\PaymentGateways\Presentation\Policies;

use App\Models\User;
use App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent\PaymentGatewayAccountRecord;

final class GatewayAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasGlobalPermission('gateway-accounts.view');
    }

    public function view(User $user, PaymentGatewayAccountRecord $account): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasGlobalPermission('gateway-accounts.create');
    }

    public function update(User $user, PaymentGatewayAccountRecord $account): bool
    {
        return $user->hasGlobalPermission('gateway-accounts.update');
    }

    public function activate(User $user, PaymentGatewayAccountRecord $account): bool
    {
        return $user->hasGlobalPermission('gateway-accounts.activate');
    }

    public function assignProducts(User $user, PaymentGatewayAccountRecord $account): bool
    {
        return $user->hasGlobalPermission('gateway-accounts.assign-products');
    }

    public function rotateCredentials(User $user, PaymentGatewayAccountRecord $account): bool
    {
        return $user->hasGlobalPermission('gateway-accounts.rotate-credentials');
    }

    public function runDiagnostics(User $user, PaymentGatewayAccountRecord $account): bool
    {
        return $user->hasGlobalPermission('gateway-accounts.run-diagnostics');
    }
}
