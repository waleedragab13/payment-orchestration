# Changelog

## 2026-11-03 — Sprint 07 closure and release verification

- Re-ran the isolated MySQL suite with the explicit `phpunit.mysql.xml` configuration: 61 tests / 164 assertions passed. The default PHPUnit path also passed: 46 tests / 143 assertions.
- Verified the previously reported CSRF `419` and Passport token-endpoint `500` failures are not reproducible in the current working tree; login and real Passport Client Credentials tests pass. No CSRF protection or OAuth authentication was weakened.
- Reproduced and documented one startup-readiness failure (`SQLSTATE[HY000] [2002] Connection refused`) when tests ran before MySQL became healthy; the isolated Compose health gate resolves it.
- Applied mechanical Laravel Pint formatting fixes; Pint now passes 298 files. PHP syntax lint passes for 295 files, route registration and migration status pass in the isolated test database, and frontend build/type-check pass.
- Verified `/login` through local Nginx and headless Chrome. Authenticated dashboard/checkout browser flows remain unexecuted because the local database migration ledger is inconsistent; no database reset was performed.
- No Paymob/PayTabs sandbox request, live financial transaction, production/staging database access, commit, or push was performed.

## 2026-11-02 — PayTabs hosted checkout integration

- Added PayTabs as a second gateway through the existing capability registry, with configurable regional HTTPS endpoints and bounded provider timeouts.
- Added encrypted merchant profile configuration, product assignment/routing, currency/payment-method eligibility, masked admin management, credential rotation, status controls, and local diagnostics.
- Added exact decimal-string PayTabs HPP request mapping, unique attempt cart IDs, provider reference persistence, query transaction inquiry, reconciliation/recovery routing, and timeout-as-unknown handling.
- Added PayTabs server callback verification using raw-body HMAC-SHA256 and separate browser-return sorted-form verification; browser returns cannot finalize payments.
- Added PayTabs adapter, signature, inquiry, amount, and timeout tests plus sandbox testing documentation. No live PayTabs API was called.
- Refactored gateway registration into auto-discovered gateway plugins; provider routes and webhook retry mapping are now owned by each gateway plugin rather than central Paymob/PayTabs registration branches.

## 2026-10-29 — Sprint 06 payment reliability and operations

- Added Paymob transaction inquiry, product-scoped reconciliation, authoritative uncertain-payment recovery, scheduled recovery jobs, and operational classifications.
- Added signed product webhook delivery hardening: HTTPS/SSRF validation, no redirects, bounded retry history, multiple callback endpoints, outbox status synchronization, and dead-letter handling.
- Added product investigation and reconciliation pages plus permission-protected verified webhook retry.
- Added provider-only reconciliation recording for unmatched external transaction references without local payment creation.
- Added product-scoped operational dashboard metrics for pending/stale payments, failed webhooks/deliveries, and unresolved reconciliation items.
- Added reliability, reconciliation, recovery, operations-runbook, and monitoring documentation with official Paymob inquiry/callback references.

## 2026-10-27 — Phase 1 database foundation

- Added module-owned migration loading through `DatabaseServiceProvider`.
- Added Phase 1 schema migrations for products, companies, currencies, access control, gateway accounts, product API clients, payment records, reliability, audit, and reconciliation.
- Standardized persisted payment amounts on signed `BIGINT` minor units and ISO `CHAR(3)` currencies.
- Added database design, ERD, project status, agent instructions, and the money ADR.
- Passport migrations remain delegated to the official package and are tracked as an environment/dependency blocker.

## 2026-10-27 — Database hardening review

- Matched Spatie Teams pivots and global permission/role semantics; added MySQL-safe global role uniqueness.
- Removed duplicate client secret material from the product mapping table.
- Added composite product ownership FKs across payment records and gateway assignments.
- Strengthened idempotency leases/recovery, webhook fingerprint deduplication, outbox/delivery retry history, and provider-only reconciliation.
- Replaced unsupported Laravel `Blueprint::check()` calls with explicit MySQL check constraints and shortened MySQL identifiers where required by the 64-character limit.
- Verified fresh migrations, module provider loading, PHP syntax, the existing Laravel tests, and isolated SQL constraint probes.

## 2026-10-27 — Sprint 02 Identity, RBAC, Products, and Audit

- Installed Laravel Fortify `v1.41.0` and Spatie Laravel Permission `v6.25.0`.
- Added Fortify authentication flows, active-user enforcement, throttling, email verification, two-factor support, and secure Super Admin bootstrap.
- Enabled Spatie Teams with `product_id`, protected the global `super-admin` role, and added product-context middleware with permission cache reset.
- Added Policies, use cases, product/company/user/membership/role/permission CRUD, safe archival, and minimal Blade admin pages.
- Added append-only audit logging for sensitive actions and a Sprint 02 compatibility migration for identity/product/access fields.
- Added feature coverage for authentication, disabled users, product isolation, role isolation, archival, and audit events.
- Added a project-local Docker Compose stack with isolated names, volumes, network, and host ports (`18080`, `13306`, `16379`) so it can run beside the shared Docker environment.

## 2026-10-27 — Sprint 03 External Integrations and OAuth2

- Installed Laravel Passport `v13.10.0` with official migrations, keys, API guard, and PHP 8.3-compatible dependency lock.
- Added Client Credentials-only product API clients with scope filtering, active product/client isolation, one-time secret create/rotate display, revoke/disable, token invalidation, and last-use tracking.
- Added versioned protected context API, request IDs, production HTTPS enforcement, client/API rate limiting, JSON error responses, admin lifecycle routes/UI, and audit events.
- Added 9 Passport integration tests (30 assertions) and documented the OAuth flow, security boundaries, risks, and deployment next steps.

## 2026-10-27 — Admin dashboard TailAdmin/Inertia integration

- Created branch `feature/admin-dashboard-tailadmin` and recorded the pre-integration baseline: Vite was unavailable because frontend dependencies were not installed; Laravel had 16 passing and 2 pre-existing CSRF `419` failures.
- Added official Inertia Laravel and Vue 3 integration without replacing Laravel, Fortify, Spatie, Passport, policies, routes, migrations, domain entities, or payment services.
- Reused selected MIT-licensed TailAdmin Vue layout, sidebar, theme/dark-mode provider, UI primitives, icons, logos, and grid assets; removed Vue Router navigation and sample operational notification data.
- Added styled Inertia authentication pages and functional admin pages for dashboard, users, products, companies, context, roles, memberships, permissions, and API clients.
- Verified TypeScript and Vite production builds; local Nginx served `/login` and generated CSS/JS assets successfully. Browser automation and the pre-existing CSRF test setup remain next steps.
- Fixed the first-load white screen by mounting Inertia before reading page state; verified rendered Login markup and no Chrome console errors on the internal Docker URL.
- Replaced copied TailAdmin logo assets and promotional copy with the Engaz Payment brand mark/wordmark in light, dark, auth, and collapsed-sidebar variants.

## 2026-10-28 — Centralized migration execution

- Collected all module-owned migration files into `database/migrations` while preserving the original module copies.
- Disabled module migration auto-loading to prevent duplicate migration discovery; no database migration files were deleted.

## 2026-10-28 — Super Admin bootstrap hardening

- Fixed bootstrap failure caused by attempting a `NULL product_id` assignment in Spatie's official `model_has_roles` table.
- Added `users.is_super_admin` for platform-level authority and kept all Spatie role assignments product-scoped with non-null team keys.

## 2026-10-28 — Roles administration UI

- Added a Roles directory, product-scoped role creation form, product selector, and clear links to product role edit/delete workflows.
- Verified migration status and ran the non-destructive `php artisan migrate` command in the local Docker stack.

## 2026-10-28 — User roles and permissions administration

- Added `/admin/users/{user}/access` with product-scoped role and direct-permission assignment/removal forms.
- Enforced active product membership, product-admin/Super Admin authorization, protected `super-admin` handling, and server-side product scoping.
- Added audit events for role and permission grants/revocations and verified both official Spatie pivots in a rolled-back integration probe.
- Added feature coverage for product-admin role and direct-permission assignment and revocation (1 test / 11 assertions passed).
- Added create-user access initialization for Product Admin, custom product roles, direct permissions, and protected Super Admin accounts.
- The user creation UI now collects the access level, product/role, and optional permissions instead of requiring a separate first assignment step.
- Added a distinct global Platform Admin level: it can manage all active products and product-user access, while only Super Admin can create or modify platform-level administrators.
- Verified RBAC/create-access coverage: 4 tests / 28 assertions passed; full-suite Passport and CSRF baseline failures remain documented in project status.

## 2026-10-28 — RBAC hardening and permission catalog

- Replaced arbitrary permission creation UI with a version-controlled module permission catalog and idempotent AccessControl seeder.
- Added system/product role matrix, reserved future permissions, searchable permission catalog, role permission matrix, role details, assigned-user listing, and safe role deletion rules.
- Restricted direct and role permission assignment to the implemented version-controlled catalog; reserved permissions are not seeded or assignable.
- Added Super Admin-only creation and product-context access for `security-admin` and `operations-admin`.
- Prevented disabling the last active global Super Admin and protected global system roles from product access removal.
- Connected the AccessControl seeder to the default `DatabaseSeeder`; idempotency verified twice with 25 implemented permissions.
- Verification: targeted RBAC tests passed, 6 tests / 35 assertions; frontend type-check and production build passed. Full suite remains 14 passed / 10 failed (59 assertions) due to the known CSRF and Passport baseline failures.
## 2026-10-28 — Sprint 04 Payment Core and Domain

- Added immutable minor-unit `Money`, explicit PaymentIntent and PaymentAttempt domain rules, and terminal-state protection.
- Added product/client-scoped idempotent payment-intent creation with canonical request hashes, replay/conflict behavior, leases, and recovery.
- Added payment intent create/list/show/cancel API routes, OAuth scope checks, product isolation, and admin list/detail/cancel pages.
- Added transactional outbox domain events for creation, cancellation, expiry, and status changes.
- Added additive payment boundary hardening for company status and idempotency client namespaces.
- Added payment domain, state-machine, API, ERD, architecture, database, and money ADR documentation.
- Verification: 9 payment tests / 16 assertions passed; migration, lint, frontend type-check/build, route checks, and diff checks passed. Existing CSRF/Passport baseline failures remain.

## 2026-10-28 — Decimal money representation replacement

- Verified all financial tables were empty before the change; no historical amount conversion was required.
- Added additive migration `2026_10_28_000004_replace_money_with_decimal` using `DECIMAL(19,4)` and renamed amount columns to `amount`, `expected_amount`, and `actual_amount`.
- Replaced Money with exact decimal-string BCMath arithmetic, precision validation from `currencies.minor_units`, comparison/equality, and exact minor-unit conversion for future adapters.
- Updated payment API, idempotency hashing inputs, DTOs, persistence mapping, admin display, tests, and documentation to use JSON string amounts.
- Superseded ADR 001 with ADR 002. No payment state-machine or provider behavior was changed.
- Verification: decimal/payment tests passed 10 tests / 18 assertions; all five current financial tables report `DECIMAL(19,4)`; frontend type-check/build passed; full suite reports 24 passed / 10 pre-existing failures (77 assertions).

## 2026-11-03 — Sprint 08 Gateway Accounts Management

- Added global Engaz gateway catalog and merchant-account administration with product/currency routing assignments.
- Added encrypted credential rotation with bounded previous-credential callback grace, secret masking, audit events, and non-transactional diagnostics.
- Added manifest-driven Paymob/PayTabs account schemas, supported regions, and global gateway RBAC. Product admins no longer access merchant-account administration.
- Added deterministic environment-aware account resolution and Sprint 08 lifecycle/security tests.
