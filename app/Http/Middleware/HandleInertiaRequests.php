<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'direction' => 'ltr',
            'auth' => [
                'user' => $user ? [
                    'id' => $user->getKey(),
                    'public_id' => $user->public_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'is_super_admin' => $user->hasGlobalSuperAdminRole(),
                    'is_admin' => $user->hasPlatformAdminAccess() && ! $user->hasGlobalSuperAdminRole(),
                    'is_platform_admin' => $user->hasPlatformAdminAccess(),
                    'is_security_admin' => $user->hasGlobalRole('security-admin'),
                    'is_operations_admin' => $user->hasGlobalRole('operations-admin'),
                    'can_view_gateways' => $user->hasGlobalPermission('gateways.view'),
                    'can_manage_gateway_accounts' => $user->hasGlobalPermission('gateway-accounts.create'),
                ] : null,
            ],
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'api_client_secret' => fn () => $request->session()->get('api_client_secret'),
            ],
        ];
    }
}
