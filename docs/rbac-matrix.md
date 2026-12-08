# RBAC Permission Matrix

Permissions are defined by `App\Modules\AccessControl\Domain\Services\PermissionCatalog` and seeded idempotently with:

```bash
php artisan db:seed --class=App\\Modules\\AccessControl\\Infrastructure\\Database\\Seeders\\AccessControlSeeder
```

The database stores global permission definitions and product-scoped assignments through the official Spatie Teams tables. Product roles can differ between products; a role assignment in Product A never grants access to Product B.

## System roles

| Role | Scope | Permission policy |
| --- | --- | --- |
| `super-admin` | Platform | Human dashboard bypass only; protected and not assignable from product UI. |
| `platform-admin` | Platform | Product/configuration and product-user administration; no Super Admin lifecycle control. |
| `security-admin` | Global role assigned per active product context | Users, roles, permissions, API clients, and audit visibility. Creation is Super Admin-only. |
| `operations-admin` | Global role assigned per active product context | Dashboard, products, API clients, and audit visibility. Creation is Super Admin-only; future payment operations remain reserved. |

## Product roles

| Role | Default permissions | Notes |
| --- | --- | --- |
| `product-admin` | Dashboard, users, roles, products, API clients | Product-scoped; never grants Engaz merchant gateway-account or secret access. |
| `finance-manager` | Dashboard, products | Payment/refund permissions remain reserved until those workflows exist. |
| `finance-viewer` | Dashboard, products | Read-only baseline until financial workflows exist. |
| `support-agent` | Dashboard, products | Support/payment troubleshooting permissions are reserved until implemented. |
| `viewer` | Dashboard, products | Read-only product baseline. |
| Custom role | Selected catalog permissions | Product-scoped and editable by authorized administrators. |

## Implemented permission catalog

| Module | Permissions |
| --- | --- |
| Dashboard | `dashboard.view` |
| Users | `users.view`, `users.create`, `users.update`, `users.deactivate` |
| Roles | `roles.view`, `roles.create`, `roles.update`, `roles.delete`, `roles.assign` |
| Permissions | `permissions.view`, `permissions.manage` |
| Products | `products.view`, `products.create`, `products.update`, `products.archive` |
| API Clients | `api-clients.view`, `api-clients.create`, `api-clients.rotate`, `api-clients.revoke` |
| Audit | `audit-logs.view` |
| Gateway Catalog | `gateways.view` |
| Gateway Accounts | `gateway-accounts.view`, `gateway-accounts.create`, `gateway-accounts.update`, `gateway-accounts.activate`, `gateway-accounts.assign-products`, `gateway-accounts.rotate-credentials`, `gateway-accounts.run-diagnostics` |

## Reserved permissions

Payments, refunds, webhooks, reconciliation, and settings permissions remain reserved until their application workflows are implemented. Gateway account permissions are implemented because gateway account administration is available. This prevents permissions from implying functionality that does not exist.

## Management rules

- Permission names are not created, renamed, or deleted from the UI.
- Custom roles cannot use system-role names.
- System roles cannot be edited or deleted through product role CRUD.
- A role assigned to users cannot be deleted; assignments must be removed first.
- Role changes, permission changes, and user access changes are audited.
- The last active global Super Admin cannot be disabled through the user lifecycle workflow.
- Product membership is required before a product role or direct permission can be assigned.
