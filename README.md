# Engaz Payment

Engaz Payment is a centralized, multi-product payment orchestration platform for Engaz products. It is one Laravel modular monolith with one primary MySQL database; it is not a microservices deployment.

## Current status

| Sprint | Status | Scope |
| --- | --- | --- |
| 01 | Complete | Modular foundation, database foundation, financial storage rules, reliability schema |
| 02 | Complete | Fortify human authentication, Spatie Teams RBAC, product isolation, products, memberships, audit logging, minimal admin UI |
| 03 | Complete | OAuth2 Client Credentials, product API clients, integration context |
| 04 | Complete | Payment intents, attempts, state transitions, decimal money, idempotency, and transactional outbox |
| 05 | Complete | Paymob hosted checkout, verified callbacks, product webhook delivery, and safe gateway boundaries |
| 06 | Complete | Inquiry, reconciliation, uncertain-outcome recovery, retries, dead letters, and operations UI |
| 07 | Complete | Testing, quality gates, security verification, and extensible gateway architecture |

Refunds, pricing, subscriptions, invoices, wallets, and payouts remain out of scope. Paymob and PayTabs are sandbox-configurable only; no live credentials or live payment claim is included.

## Technology stack

- Laravel `v12.70.2` through the committed lock file.
- PHP constraint `^8.2`, Composer platform locked to PHP `8.3.0`; runtime target is PHP 8.3+.
- MySQL 8, Redis, Docker Compose, Nginx, and PHP-FPM are the target runtime services.
- Laravel Fortify `v1.41.0` for human authentication.
- Spatie Laravel Permission `v6.25.0` with Teams enabled and `product_id` as the team key.
- Inertia Laravel `v2.0.28` with Vue `3.5`, TypeScript, Vite, and the TailAdmin Vue open-source design system.
- PHPUnit 11 and Laravel Pint for quality checks.

## Architecture

The application is a modular monolith. Each module keeps business workflows in Application use cases, business invariants in Domain services/value objects, persistence in Infrastructure, and HTTP/CLI adapters in Presentation.

```text
app/Modules/{Identity,AccessControl,Products,Audit}/
  Domain/
  Application/
  Infrastructure/
  Presentation/
  Providers/
```

Current modules are Identity, AccessControl, Products, Integrations, Currencies, PaymentGateways, Payments, Notifications, Audit, and SharedKernel. See [`docs/architecture.md`](docs/architecture.md) and [`docs/architecture-rules.md`](docs/architecture-rules.md).

## Module responsibilities

- Identity: users, active status, Fortify login/logout/password reset/email verification/2FA, and secure Super Admin bootstrap.
- AccessControl: Spatie roles/permissions, product memberships, product context, policies, and authorization middleware.
- Products: product lifecycle, archival, and product-scoped administration. Business/customer identity remains owned by the originating product system.
- Audit: append-only application audit records for sensitive changes.
- Integrations: official Passport OAuth2 Client Credentials, product-client mapping, scopes, lifecycle, rotation, and product isolation.
- Payments: payment intent/attempt domain, checkout orchestration, inquiry/reconciliation/recovery, state history, and transactional outbox.
- PaymentGateways: gateway catalog, merchant accounts, auto-discovered gateway plugins, provider adapters/webhook verification, and provider status contracts.

## Environment requirements

Install PHP 8.3+, Composer 2, MySQL 8, Redis, Node.js/npm, and Docker. The project-local verification stack uses PHP 8.3, MySQL 8.4, Redis, Nginx, and PHP-FPM.

Copy `.env.example` to `.env`, generate an application key, and set the database/Redis values. Never commit real credentials, gateway secrets, OAuth secrets, or provider payloads.

Important variables include `APP_KEY`, `APP_URL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `REDIS_HOST`, `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION`, and `MAIL_MAILER`.

Integration controls include `PASSPORT_ACCESS_TOKEN_TTL` and `PASSPORT_CLIENT_CREDENTIALS_TTL` (10 minutes by default), `INTEGRATION_RATE_LIMIT_PER_MINUTE`, and `OAUTH_TOKEN_RATE_LIMIT_PER_MINUTE`. Passport keys are generated into `storage/` and are ignored by Git.

## Installation and database setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan identity:bootstrap-super-admin admin@example.test --name="Initial Admin"
```

The bootstrap command asks for the password interactively, requires confirmation and at least 12 characters, marks the account verified/active, marks the account as the protected platform Super Admin, creates the global `super-admin` role definition, and assigns that role to existing products using non-null Spatie team keys. It never contains a production credential.

All migrations are executed from the canonical `database/migrations` directory. Module-owned copies remain under `app/Modules/*/Infrastructure/Database/Migrations` for ownership/reference, while `DatabaseServiceProvider` deliberately does not load them to prevent duplicate execution. The existing Laravel authentication migrations and official Passport migrations are preserved. Do not use `migrate:fresh` against a shared or production database.

## Isolated local Docker

For a project-local environment that does not compete with the shared Docker stack, use [`docker-compose.local.yml`](docker-compose.local.yml). It uses PHP 8.3, Nginx, MySQL 8.4, and Redis with host ports `18080`, `13306`, and `16379`. Full commands and the optional `engaz.payment` host mapping are documented in [`docs/docker-local.md`](docs/docker-local.md).

## Authentication and authorization

Fortify provides `/login`, `/logout`, password reset, email verification, password confirmation, profile/password update, and two-factor routes. Registration is intentionally disabled; users are created by the protected admin workflow.

Inactive users cannot authenticate or use the admin area. Login throttling is five attempts per minute per email/IP key. Session authentication is for humans only.

Spatie Permission is the only RBAC implementation. Its official tables are used with Teams enabled:

- `permissions` are global.
- `roles.product_id` is nullable for global role definitions; product roles carry a product ID.
- `model_has_roles` and `model_has_permissions` require `product_id` and include it in their primary keys.
- `users.is_super_admin` is the platform-level bootstrap flag; it avoids a `NULL` team assignment in Spatie's official non-null pivot tables.
- `users.is_admin` is the platform Admin flag. Platform Admins can manage all active products but cannot manage Super Admin lifecycle operations.
- Global `security-admin` and `operations-admin` accounts are created only by a Super Admin and receive their versioned role permissions across active products; they do not receive future payment permissions before those workflows exist.
- `user_product_access` is the explicit active membership boundary.
- `super-admin` is protected and cannot be created/assigned/deleted from product CRUD workflows.

Product context middleware validates the active product against membership or the protected Super Admin role, sets Spatie’s team resolver, clears permission cache/relations on switches, and clears context after the request. Policies and product-scoped queries provide the second isolation boundary.

## Admin routes

Fortify routes are package-owned. Application routes include:

- `/dashboard` and `/admin/context` for product selection.
- `/admin/products` for product CRUD and archival.
- `/admin/gateways` shows the installed gateway catalog, and `/admin/gateway-accounts` manages Engaz-owned accounts and product/currency routing assignments through gateway manifests.
- `/admin/products/{product}/roles` for product-scoped role CRUD.
- `/admin/roles` and `/admin/roles/create` for the product-scoped role directory and role creation form.
- `/admin/products/{product}/memberships` for membership and role assignment.
- `/admin/users` for user CRUD and activation/deactivation.
- `/admin/users/create` for creating a user with initial Super Admin, Platform Admin, Security Admin, Operations Admin, Product Admin, or custom product-role access and optional direct permissions.
- `/admin/users/{user}/access` for product-scoped role and direct-permission assignment/removal.
- `/admin/permissions` for the system-defined permission catalog and role usage matrix; permission names are seeded from code, not created from the UI.
- `/admin/products/{product}/api-clients` for product API client creation, status, rotation, disable, and revoke.
- `/admin/products/{product}/payment-intents` and `/admin/products/{product}/payment-intents/{public_id}` for product-scoped intent review and safe cancellation.
- `/admin/products/{product}/reconciliation` for scheduled/manual reconciliation and provider-only external transaction review.
- `/admin/products/{product}/investigations` for payment evidence, verified webhook retry, and local transaction review.

All admin routes require an authenticated active human user. Product routes require a valid product context.

## Product API authentication

Product backends use Passport's official OAuth2 Client Credentials flow. A client belongs to exactly one product through `product_api_clients`; the mapping stores only the Passport client identifier and authorization metadata. Passport owns the hashed secret in `oauth_clients`. Secrets are shown only after create/rotate and never appear in list/detail responses or logs.

Supported scopes include `integration:context`, `payment-intents:create`, `payment-intents:read`, and `payment-intents:cancel`. Create a client from the product admin page, then request a short-lived token:

```bash
curl -u 'OAUTH_CLIENT_ID:OAUTH_CLIENT_SECRET' \
  -d grant_type=client_credentials \
  -d scope='integration:context payment-intents:create payment-intents:read payment-intents:cancel' \
  https://engaz.payment/oauth/token
```

Use the token only with the versioned API:

```bash
curl -H "Authorization: Bearer ACCESS_TOKEN" \
  https://engaz.payment/api/v1/integration/context
```

The response contains only the product public ID/code, mapped client public ID, and authorized scopes. Product identity is resolved from the authenticated client; request-body or header `product_id` values are ignored. Production OAuth and API requests require HTTPS. Client revoke/disable immediately invalidates issued tokens; rotation revokes existing tokens and displays a new secret once. Client Credentials does not issue refresh tokens.

## Payment Intent API

`POST /api/v1/payment-intents` requires an `Idempotency-Key` and the `payment-intents:create` scope. The authenticated Passport client supplies the product context; `product_id` is never accepted from the caller. Repeating a key with the same canonical request replays the original response, while a different request returns `409`. A stale processing lease can be recovered by a later request. See [`docs/api/payment-intents.md`](docs/api/payment-intents.md).

Payment amounts are positive decimal strings persisted as `DECIMAL(19,4)`, with precision validated against the product currency's `minor_units`. Creation writes the intent, status history, and outbox event in one MySQL transaction. Hosted checkout is requested with `POST /api/v1/payment-intents/{public_id}/checkout`, an idempotency key, and the `payment-intents:checkout` scope. Checkout timeouts remain `unknown`; the redirect is never treated as payment confirmation.

Paymob callbacks are accepted only after the official HMAC-SHA512 field calculation and account integration match. Transaction inquiry uses Paymob's bearer-authenticated transaction endpoint for reconciliation/recovery. See [`docs/reconciliation.md`](docs/reconciliation.md), [`docs/payment-recovery.md`](docs/payment-recovery.md), and [`docs/operations-runbook.md`](docs/operations-runbook.md).

PayTabs Hosted Payment Page is available through the same checkout route using `gateway=paytabs`. Engaz-owned gateway accounts are managed globally from `/admin/gateways` and `/admin/gateway-accounts`; product assignments are routing configuration, not product-owned merchant credentials. Credentials are encrypted and never returned after create/rotation. PayTabs callback and browser-return signature verification are separate, and only the verified server callback or authoritative inquiry can finalize payment. See [`docs/gateways/paytabs.md`](docs/gateways/paytabs.md), [`docs/gateways/paytabs-testing.md`](docs/gateways/paytabs-testing.md), and [`docs/gateway-account-management.md`](docs/gateway-account-management.md).

The product admin area also includes an **Integration playground**. It behaves like an external Client Credentials client by calling the configured `/oauth/token`, `/api/v1/payment-intents`, and hosted-checkout endpoints over HTTP. Enable it only in local/sandbox environments with `INTEGRATION_PLAYGROUND_ENABLED=true`; the configured base URL is server-side, secrets are not persisted, and bearer tokens are not written to logs.

### Adding a gateway

Gateway integrations are plugins. Add a `*GatewayPlugin` under `app/Modules/PaymentGateways` and keep the adapter, inquiry, webhook mapper/verifier, provider routes, and provider-specific administration inside that gateway's files. The core checkout, reconciliation, recovery, webhook finalization, and retry workflows must not be edited for a new provider.

## Tests and quality

```bash
php artisan test
vendor/bin/pint --test
php artisan route:list
php artisan migrate:status
```

The isolated MySQL suite reports 66 passed / 185 assertions, including the Sprint 08 gateway-account lifecycle/security tests, gateway plugin, payment-core, OAuth, reliability, and Sprint 07 security tests. The default test path reports 51 passed / 164 assertions. Frontend type-check and production build also pass. PHP checks run in Docker because the host does not have PHP/Composer.

## Documentation and decisions

- [`docs/architecture.md`](docs/architecture.md)
- [`docs/gateway-plugin-architecture.md`](docs/gateway-plugin-architecture.md)
- [`docs/adding-a-payment-gateway.md`](docs/adding-a-payment-gateway.md)
- [`docs/database-design.md`](docs/database-design.md)
- [`docs/authorization.md`](docs/authorization.md)
- [`docs/rbac-matrix.md`](docs/rbac-matrix.md)
- [`docs/authentication.md`](docs/authentication.md)
- [`docs/PROJECT_STATUS.md`](docs/PROJECT_STATUS.md)
- [`docs/CHANGELOG.md`](docs/CHANGELOG.md)
- [`docs/adr/001-money.md`](docs/adr/001-money.md)

Financial data uses exact decimal strings and ISO 4217 currencies. `FLOAT`, `DOUBLE`, and PHP floating-point arithmetic are prohibited. Provider-specific minor-unit conversion belongs inside future gateway adapters.

## Admin dashboard frontend

The admin and authentication screens use selected free components from the official [TailAdmin Vue repository](https://github.com/TailAdmin/vue-tailwind-admin-dashboard), licensed under MIT. The integration keeps Laravel as the server, uses Inertia for navigation/forms, and does not install Vue Router. TailAdmin's sidebar, responsive layout, theme provider, dark mode, and accessible UI primitives are reused; branding is Engaz Payment, and sample operational data and premium features are not copied.

Install and verify the frontend with:

```bash
npm install
npm run build
npm run type-check
```

Implemented presentation pages are Login, password reset request/reset, email verification, 2FA challenge, Dashboard, Users, Roles & Permissions, Products, Product Context, Product Memberships, API Clients, the global Gateway Catalog and Gateway Accounts management pages, Payments, and the Integration Playground. User creation supports Super Admin, platform Admin, Product Admin, custom product roles, and optional direct permissions. All forms still submit to the existing Fortify/admin routes and retain server-side validation, Policies, Spatie authorization, product context, OAuth secret handling, and one-time secret display.

## Known risks and next steps

- Passport production key custody, rotation, and TLS termination still require deployment secret management.
- OAuth token endpoint throttling is IP-based; resource API throttling is client-based.
- The TailAdmin/Inertia UI is integrated, but browser-level CRUD, responsive, and dark-mode checks still need a browser automation pass.
- The Inertia root bootstrap must mount the official Inertia `App` before consuming page state; this is now covered by a headless Chrome smoke check for `/login`.
- Add automated concurrency tests for product context, role cache isolation, and future idempotency workflows.
- Sandbox E2E, the opt-in concurrency harness, and authenticated browser/queue-worker verification remain deployment checks requiring dedicated test credentials, a consistent local test database, and a public HTTPS callback. Refunds and other payment products remain intentionally out of scope.
