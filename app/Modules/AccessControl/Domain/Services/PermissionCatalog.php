<?php

namespace App\Modules\AccessControl\Domain\Services;

final class PermissionCatalog
{
    /**
     * Permissions marked as reserved are documented for future modules but are
     * intentionally not seeded or exposed until their workflows exist.
     *
     * @return list<array{name: string, module: string, description: string, reserved?: bool}>
     */
    public static function definitions(): array
    {
        return [
            ['name' => 'dashboard.view', 'module' => 'Dashboard', 'description' => 'View the administration dashboard.'],
            ['name' => 'users.view', 'module' => 'Users', 'description' => 'View dashboard users.'],
            ['name' => 'users.create', 'module' => 'Users', 'description' => 'Create dashboard users.'],
            ['name' => 'users.update', 'module' => 'Users', 'description' => 'Update dashboard users.'],
            ['name' => 'users.deactivate', 'module' => 'Users', 'description' => 'Enable or disable dashboard users.'],
            ['name' => 'roles.view', 'module' => 'Roles', 'description' => 'View roles and role assignments.'],
            ['name' => 'roles.create', 'module' => 'Roles', 'description' => 'Create custom product roles.'],
            ['name' => 'roles.update', 'module' => 'Roles', 'description' => 'Update custom product roles.'],
            ['name' => 'roles.delete', 'module' => 'Roles', 'description' => 'Delete unused custom product roles.'],
            ['name' => 'roles.assign', 'module' => 'Roles', 'description' => 'Assign roles to product users.'],
            ['name' => 'permissions.view', 'module' => 'Permissions', 'description' => 'View the system permission catalog.'],
            ['name' => 'permissions.manage', 'module' => 'Permissions', 'description' => 'Manage system authorization configuration.'],
            ['name' => 'products.view', 'module' => 'Products', 'description' => 'View products.'],
            ['name' => 'products.create', 'module' => 'Products', 'description' => 'Create products.'],
            ['name' => 'products.update', 'module' => 'Products', 'description' => 'Update products.'],
            ['name' => 'products.archive', 'module' => 'Products', 'description' => 'Archive products.'],
            ['name' => 'api-clients.view', 'module' => 'API Clients', 'description' => 'View product API clients.'],
            ['name' => 'api-clients.create', 'module' => 'API Clients', 'description' => 'Create product API clients.'],
            ['name' => 'api-clients.rotate', 'module' => 'API Clients', 'description' => 'Rotate product API client credentials.'],
            ['name' => 'api-clients.revoke', 'module' => 'API Clients', 'description' => 'Revoke product API clients.'],
            ['name' => 'audit-logs.view', 'module' => 'Audit', 'description' => 'View audit history.'],
            ['name' => 'gateways.view', 'module' => 'Gateway Catalog', 'description' => 'View installed gateway capabilities and account counts.'],
            ['name' => 'gateway-accounts.view', 'module' => 'Gateway Accounts', 'description' => 'View Engaz-owned gateway accounts with secrets masked.'],
            ['name' => 'gateway-accounts.create', 'module' => 'Gateway Accounts', 'description' => 'Create Engaz-owned gateway accounts.'],
            ['name' => 'gateway-accounts.update', 'module' => 'Gateway Accounts', 'description' => 'Update non-secret gateway account configuration.'],
            ['name' => 'gateway-accounts.activate', 'module' => 'Gateway Accounts', 'description' => 'Activate or deactivate gateway accounts.'],
            ['name' => 'gateway-accounts.assign-products', 'module' => 'Gateway Accounts', 'description' => 'Assign gateway accounts to authorized products.'],
            ['name' => 'gateway-accounts.rotate-credentials', 'module' => 'Gateway Accounts', 'description' => 'Rotate encrypted gateway credentials.'],
            ['name' => 'gateway-accounts.run-diagnostics', 'module' => 'Gateway Accounts', 'description' => 'Run safe gateway account diagnostics.'],
            ['name' => 'payments.view', 'module' => 'Payments', 'description' => 'Reserved for payment workflows.', 'reserved' => true],
            ['name' => 'payments.create', 'module' => 'Payments', 'description' => 'Reserved for payment workflows.', 'reserved' => true],
            ['name' => 'payments.retry', 'module' => 'Payments', 'description' => 'Reserved for payment workflows.', 'reserved' => true],
            ['name' => 'payments.export', 'module' => 'Payments', 'description' => 'Reserved for payment workflows.', 'reserved' => true],
            ['name' => 'refunds.view', 'module' => 'Refunds', 'description' => 'Reserved for refund workflows.', 'reserved' => true],
            ['name' => 'refunds.request', 'module' => 'Refunds', 'description' => 'Reserved for refund workflows.', 'reserved' => true],
            ['name' => 'refunds.approve', 'module' => 'Refunds', 'description' => 'Reserved for refund workflows.', 'reserved' => true],
            ['name' => 'refunds.reject', 'module' => 'Refunds', 'description' => 'Reserved for refund workflows.', 'reserved' => true],
            ['name' => 'webhooks.view', 'module' => 'Webhooks', 'description' => 'Reserved for webhook workflows.', 'reserved' => true],
            ['name' => 'webhooks.retry', 'module' => 'Webhooks', 'description' => 'Retry verified webhook processing.'],
            ['name' => 'reconciliation.view', 'module' => 'Reconciliation', 'description' => 'View reconciliation runs and discrepancies.'],
            ['name' => 'reconciliation.run', 'module' => 'Reconciliation', 'description' => 'Trigger a product-scoped reconciliation run.'],
            ['name' => 'reconciliation.resolve', 'module' => 'Reconciliation', 'description' => 'Resolve a reconciliation discrepancy with evidence.'],
            ['name' => 'payments.investigate', 'module' => 'Payments', 'description' => 'Investigate payment attempts and provider evidence.'],
            ['name' => 'settings.view', 'module' => 'Settings', 'description' => 'Reserved for settings workflows.', 'reserved' => true],
            ['name' => 'settings.update', 'module' => 'Settings', 'description' => 'Reserved for settings workflows.', 'reserved' => true],
        ];
    }

    /** @return list<array{name: string, module: string, description: string, reserved?: bool}> */
    public static function implemented(): array
    {
        return array_values(array_filter(self::definitions(), fn (array $permission): bool => ! ($permission['reserved'] ?? false)));
    }

    /** @return list<string> */
    public static function rolePermissions(string $role): array
    {
        $implemented = array_column(self::implemented(), 'name');

        return match ($role) {
            'super-admin' => ['*'],
            'platform-admin' => $implemented,
            'security-admin' => array_values(array_filter($implemented, fn (string $name): bool => str_starts_with($name, 'users.') || str_starts_with($name, 'roles.') || str_starts_with($name, 'permissions.') || str_starts_with($name, 'api-clients.') || $name === 'audit-logs.view' || $name === 'gateways.view' || $name === 'gateway-accounts.view')),
            'operations-admin' => array_values(array_filter($implemented, fn (string $name): bool => str_starts_with($name, 'dashboard.') || str_starts_with($name, 'products.') || str_starts_with($name, 'api-clients.') || str_starts_with($name, 'gateway') || str_starts_with($name, 'gateways.') || $name === 'audit-logs.view')),
            'product-admin' => array_values(array_filter($implemented, fn (string $name): bool => str_starts_with($name, 'dashboard.') || str_starts_with($name, 'users.') || str_starts_with($name, 'roles.') || str_starts_with($name, 'products.') || str_starts_with($name, 'api-clients.'))),
            'finance-manager', 'finance-viewer', 'support-agent', 'viewer' => ['dashboard.view', 'products.view'],
            default => [],
        };
    }

    public static function isSystemRole(string $name): bool
    {
        return in_array($name, [
            'super-admin', 'platform-admin', 'security-admin', 'operations-admin',
            'product-admin', 'finance-manager', 'finance-viewer', 'support-agent', 'viewer',
        ], true);
    }

    public static function isGlobalRole(string $name): bool
    {
        return in_array($name, ['super-admin', 'platform-admin', 'security-admin', 'operations-admin'], true);
    }

    public static function isImplemented(string $name): bool
    {
        return in_array($name, array_column(self::implemented(), 'name'), true);
    }
}
