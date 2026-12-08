# Authorization and Product Isolation

## Model

Authorization has three practical levels:

1. **Super Admin** — unrestricted platform authority, including creating platform Admins and Super Admins.
2. **Platform Admin** — all active product data and administration, including product users and their access, but no Super Admin lifecycle control.
3. **Product context** — Product Admins and users are limited to the product(s) and permissions explicitly assigned to them.

Spatie Laravel Permission `v6.25.0` is the only RBAC implementation. Teams are enabled before migrations and `product_id` is the configured team key. The official tables are used; product assignments require product context and global permissions remain outside a product.

## Expected roles

- Super Admin — global access, not assignable by product administrators.
- Platform Admin — global product administration, but cannot create or modify Super Admin accounts.
- Product Admin — administers one or more assigned products.
- Product Finance — payment/refund/transaction operations for assigned products.
- Product Viewer — read-only access for assigned products.
- Custom roles — product-scoped permission bundles subject to protected-permission rules.

A user may be Finance for CRM and Viewer for HRM. An assignment to CRM never authorizes access to Navi.

## Enforcement rules

- Scope queries by product before fetching records.
- Check policies for the requested action after scoping.
- Apply the same rules to exports, direct IDs/ULIDs, refunds, gateway accounts, webhook history, and audit views.
- Reject arbitrary product IDs from product API callers.
- Never permit ordinary administrators to grant global permissions or Super Admin access.
- User role and direct-permission assignments are managed only inside an active product context.
- A target user must have an active `user_product_access` membership before a product role or direct permission can be assigned.
- Product administrators can manage access only for products they administer; platform Super Admin may manage active products.
- Platform Admins can manage active products and product-user access across the platform; they do not receive Super Admin lifecycle privileges.
- The protected `super-admin` role cannot be assigned through the user-access UI. Direct permissions are product-scoped through Spatie's team resolver.
- Clear product context at request/job boundaries; queue jobs carry an explicit context ID.
- Test both allowed and denied paths, including cross-product direct-record access.

`ResolveProductContext` validates active membership or the protected global Super Admin role, sets Spatie's team resolver, clears the permission cache and loaded role relations, and clears the context in a `finally` block. The Super Admin role definition is global, while its team-aware assignments are created per active product so the official non-null pivot key remains intact. The bootstrap command also sets `users.is_super_admin`, which represents platform authority before any product exists without creating a `NULL` pivot assignment.

Frontend visibility is convenience only. Backend policies and query scopes remain authoritative.

## User access administration

The admin user directory exposes `/admin/users/{user}/access`. The page requires a selected active product and provides separate workflows for:

- assigning/removing product roles;
- assigning/removing direct product permissions; and
- viewing the effective product-scoped assignments without exposing credentials.

All mutations are validated server-side, audited, and use Spatie's official `model_has_roles` and `model_has_permissions` tables. Creating a role remains available from `/admin/roles/create`; assigning a role does not create or modify the role definition.

User creation at `/admin/users/create` initializes access in the same transaction. Super Admin sets the protected platform flag and assigns the global role across active products; Platform Admin sets the platform-admin flag and receives the global `platform-admin` role; Security Admin and Operations Admin receive only their corresponding catalog roles across active products; Product Admin creates/uses the product-scoped `product-admin` role; Custom product role requires an existing role in the selected product. Optional direct permissions are assigned to that same product and must exist in the implemented catalog. Only Super Admin can create global administrator accounts.
