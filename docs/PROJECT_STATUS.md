# Project Status

## Current task

Sprint 08 — Gateway Accounts Management & Configuration. Sprint 07 verification and the working Paymob/PayTabs integrations are preserved. Refunds, subscriptions, pricing, invoices, wallets, and payouts remain out of scope.

## HR integration test fixture (2026-11-09)

- Added the idempotent `HrProductSeeder`, which creates the active `hr` product when absent and assigns the existing `EGP` currency without creating gateway credentials or an OAuth secret.
- Added `HrPaymentScenarioTest` covering Client Credentials OAuth, HR payment-intent creation, mocked PayTabs hosted checkout, invalid callback signature rejection, verified success callback processing, duplicate callback deduplication, and exactly one captured transaction.
- Focused verification: `php artisan test tests/Feature/HrPaymentScenarioTest.php` — **1 passed / 19 assertions**. Pint passed for both new PHP files. All provider HTTP traffic was mocked; no live or sandbox provider request and no real payment were made.
- Ran `php artisan db:seed --class='Database\\Seeders\\HrProductSeeder' --force` against the project-local Payment database. Verified product `HR` (`code=hr`, `status=active`) and its `EGP` assignment.
- Next integration step: create the persistent HR OAuth client and configure a sandbox gateway account only after the HR Backend path and callback URL are supplied. Client secrets remain one-time values and are not stored by the seeder.

## Payment intent local E2E incident (2026-11-08)

- Reproduced the Integration Playground failure on `POST /api/v1/payment-intents`. The local long-lived database had the removed legacy identity columns (`external_company_subdomain`, `external_company_id`, and `product_company_id`) and a stale `2026_11_02_000003_store_external_company_identity_on_payment_intents` migration record, while the current runtime writes `source_subdomain`. MySQL therefore raised `Unknown column 'source_subdomain' in 'field list'` and the API returned `500`.
- Added the canonical and module-reference copies of `2026_11_08_000001_repair_legacy_payment_intent_source_subdomain`. It is a no-op on fresh/current schemas; on legacy schemas it preserves and normalizes the existing subdomain, renames it to the canonical `source_subdomain`, enforces `VARCHAR(63) NOT NULL`, and retains/adds the product/subdomain/time index. No database reset or financial-row deletion was performed.
- Mapped invalid Money precision at the payment-intent API boundary to a structured `422` validation response. Mapped repeated/unsafe cancellation domain failures to `409` instead of leaking a generic `500`.
- Added `PaymentIntentApiTest` regression coverage for EGP over-precision and repeated cancellation.
- Applied the repair to the local Docker database with `php artisan migrate --force`; the migration completed and the resulting `source_subdomain` column/index were verified directly in MySQL.
- Local real-HTTP scenario matrix: **23 passed / 0 failed**. It covered valid/invalid OAuth credentials, integration context, create, exact replay and replay header, idempotency-body conflict, duplicate external reference, numeric/zero/over-precision amounts, disabled currency, invalid subdomain, missing idempotency key, missing bearer token, list/show/not-found, cancellation/repeated cancellation, checkout idempotency, and the unconfigured-gateway response.
- Focused isolated MySQL suite: `php artisan test -c phpunit.mysql.xml tests/Feature/PaymentIntentApiTest.php tests/Feature/PaymentCoreTest.php tests/Feature/IntegrationsOAuthTest.php` — **13 passed / 47 assertions**.
- Full isolated MySQL suite: `php artisan test -c phpunit.mysql.xml` — **68 passed / 195 assertions**.

### Remaining external E2E step

- A real hosted checkout and provider callback were not sent because product `2` has no assigned gateway account and no Paymob/PayTabs sandbox credentials or public HTTPS callback were supplied. The local API correctly returns `502` with `No active gateway account supports this product and currency.`
- Configure and assign a dedicated sandbox account with EGP, provide its test credentials and public HTTPS callback, then run approved/declined/duplicate/invalid-signature provider scenarios. Adapter, signature, timeout, inquiry, and exact-money coverage already passes in the isolated suite; this does not replace the real sandbox run.

## Sprint 08 implementation status (2026-11-03)

- Completed the audit in [`docs/sprint-08-audit.md`](sprint-08-audit.md). The previous administration was product-scoped and product-admin access could reach merchant-account routes; both issues were corrected without weakening production CSRF, OAuth, or provider verification controls.
- Added the Engaz-owned global gateway catalog and account lifecycle: create, non-secret edit, activation status, product/currency assignments, encrypted credential rotation, audit history, and safe local diagnostics.
- Added additive account metadata for display name, provider account identifier, region, and short-lived encrypted previous credentials. Existing account/payment rows are retained; no destructive migration or financial feature was introduced.
- Gateway manifests now drive supported environments, regions, schemas, and diagnostics. Paymob and PayTabs remain auto-discovered plugins with provider-owned adapters, verifiers, inquiry services, and routes.
- Resolver selection now includes configured environment and a stable account-ID tie-break. Payment attempts continue to retain their selected account; verified callbacks may accept only the current credential or the bounded previous-credential grace value.
- Global gateway permissions are restricted to platform/super/security/operations roles as defined in [`docs/gateway-account-management.md`](gateway-account-management.md). Product admins do not receive merchant-account permissions or secret visibility.
- Automated Sprint 08 lifecycle/security coverage was added in `tests/Feature/GatewayAccountManagementTest.php`. Frontend type-check and build pass. The isolated MySQL suite now reports **66 passed / 185 assertions**; the default test path reports **51 passed / 164 assertions**. Isolated migration, lint, route, and test verification is recorded in [`docs/sprint-08-test-results.md`](sprint-08-test-results.md).

## Sprint 07 closure verification (2026-11-03)

- Reproduced the current test state in the isolated Docker MySQL environment. `php artisan test -c phpunit.mysql.xml`: **61 passed / 164 assertions**. The default `php artisan test` path also passes: **46 passed / 143 assertions**.
- The previously reported 10 legacy failures (CSRF `419` and Passport token-endpoint `500`) are **not reproducible** in the current working tree. The current login/authentication tests and all 9 OAuth tests pass through the real middleware and Passport token endpoint. No application exception or stack trace exists for those reported failures in the current state, so they are classified as a stale historical report or obsolete test-environment setup, not an active application defect.
- One transient environment failure was reproduced when a test container started before MySQL was ready: `SQLSTATE[HY000] [2002] Connection refused`. Re-running after the Compose health check passed resolved it; this is an environment/readiness issue, not a Laravel failure.
- `vendor/bin/pint --test` initially found 50 formatting issues across 298 PHP files. Pint applied only mechanical formatting; the gate now passes for all 298 files. PHP syntax lint passes for 295 application/config/route/database/test files.
- `php artisan route:list` shows 111 routes and `php artisan migrate:status` shows every migration applied in the isolated test database. `npm run build` and `git diff --check` pass.
- Browser smoke is partially verified: local Nginx returned `200 OK` for `/login`, and headless Chrome rendered the Inertia `Auth/Login` form. Authenticated dashboard/checkout browser flows were not executed because the local database has an inconsistent migration ledger (`create_products_table` is pending while `products` already exists); no reset was performed.
- Real Paymob/PayTabs sandbox E2E and the opt-in concurrency harness remain **not executed**. No live financial transaction, provider request, or production/staging database was used.

## Sprint 06 implementation status

- Added PayTabs as a second hosted-checkout gateway using the existing capability registry, with region-aware endpoints, encrypted merchant profiles, product assignments, exact decimal major-unit serialization, callback/return verification, inquiry, reconciliation, and recovery integration.
- Added product-scoped PayTabs gateway administration with masked configuration, one-time server-key entry/rotation, status controls, currency/payment-method eligibility, and safe local diagnostics.
- Added PayTabs gateway tests and sandbox procedure documentation in `docs/gateways/paytabs.md` and `docs/gateways/paytabs-testing.md`.
- Refactored gateway registration into auto-discovered `*GatewayPlugin` classes. Provider webhook/return routes and provider mappers are owned by each plugin, while generic gateway-account administration is registered once by the core gateway module; adding a new gateway does not require central registry, checkout, reconciliation, or webhook-finalization edits.
- Added a product-scoped Integration Playground that simulates an external OAuth Client Credentials client over real HTTP, then creates payment intents and hosted checkouts without persisting secrets or bearer tokens.
- Added a local PayTabs callback simulator to the playground for approved, declined, duplicate, and invalid-signature webhook lifecycle tests without exposing the encrypted server key.
- Integration Playground verification: HTTP client contract test passed (1 test / 4 assertions); frontend type-check passed and the four playground routes are registered.
- Added product currency administration for active catalog currencies, including local `EGP` reference data, product assignment/removal routes, and an Inertia UI link from Products.
- Product-currency verification: `2026_11_02_000002_register_egp_currency` applied in local Docker MySQL; PHP lint, route registration, frontend type-check/build, and `git diff --check` passed.
- Fixed Integration Playground hosted-checkout 500/409 recovery: the idempotency lease update now targets the table primary key `id` explicitly instead of Query Builder's `whereKey()` alias for the UUID `key` column. The playground now also surfaces nested upstream API error messages.
- Fixed hosted checkout money reconstruction for DECIMAL storage padding: `10.0000` is now normalized to `10.00` for a two-decimal currency, while non-zero precision beyond the currency limit remains rejected.
- Verification: PHP 8.3 syntax lint, `php artisan optimize:clear`, `npm run build`, Money unit tests (6 tests / 9 assertions), and `git diff --check` passed. No live PayTabs request was made.
- Updated product navigation to visually separate additional context/testing tools from the primary product setup links, and replaced the PayTabs currencies multi-select list with a dropdown plus selected-currency chips that supports multiple currencies.
- Finalized payment intent business identity as `source_subdomain` plus the authenticated `product_id`; removed the obsolete ProductCompany model, routes, UI, relationships, and schema references. No legacy compatibility layer or data backfill is retained because the project has no production data.
- Updated API, playground, admin displays, tests, and documentation to use the product-system-owned `source_subdomain` identifier.
- Verification for the identity refactor: the isolated MySQL suite passed after updating the final schema and tests; frontend type-check/build, PHP lint, and `git diff --check` passed.

## Sprint 07 verification

- Removed the obsolete ProductCompany model, relationships, routes, permissions, UI, migration naming, and payment-intent fields. Payment intents now carry only `product_id` and the product-system `source_subdomain` business identifier.
- Added manifest-driven gateway contracts, capability metadata, encrypted generic account configuration, generic account administration, and generic provider account resolution. Admin gateway routes no longer belong to PayTabs.
- Full isolated MySQL suite: 61 passed / 164 assertions. Frontend `npm run build`, PHP syntax checks, route registration, and `git diff --check` passed.
- Real provider sandbox E2E and the opt-in 20-request concurrency harness remain deployment/test-environment steps; no live provider request was made.

- Added provider status-inquiry contract and Paymob transaction inquiry adapter with bounded timeouts, identity checks, exact decimal/minor-unit evidence, and ambiguous-outcome handling.
- Added product/gateway-scoped reconciliation runs and items with mismatch classifications, unresolved evidence, counters, and manual operations UI.
- Added safe recovery for uncertain attempts; only authoritative matching provider evidence can finalize an attempt or create a transaction.
- Added scheduled stale-attempt recovery, pending-payment recovery, reconciliation, and outbox dispatch jobs with dedicated queues.
- Added signed product webhook delivery with HTTPS/SSRF validation, no redirects, retry history, response redaction, multiple endpoint support, and dead-letter states.
- Added verified webhook retry from the product investigation UI with permission `webhooks.retry`.
- Added provider-only reconciliation entry using an authenticated transaction inquiry; unmatched external transactions are recorded as `provider_only` without creating a local payment.
- Added product-scoped operational metrics to the dashboard for pending payments, stale attempts, failed inbound/outbound webhooks, and unresolved reconciliation items.
- Added operations documentation in `docs/reconciliation.md`, `docs/payment-recovery.md`, `docs/operations-runbook.md`, and `docs/monitoring.md`.

## Sprint 06 verification

- Applied additive migrations `2026_10_29_000001` through `2026_10_29_000004` with the local Docker MySQL instance; no database reset was used.
- `php artisan schedule:list` confirms the three reliability schedules and their queues.
- Paymob adapter, HMAC, inquiry, and webhook-policy tests: 4 passed / 10 assertions. Payment-core regression tests: 2 passed / 12 assertions. Frontend type-check and production build passed.
- Full suite after Sprint 06 additions: 28 passed / 10 failed (87 assertions); the 10 failures remain the documented pre-existing login CSRF 419 and Passport token endpoint 500 failures.
- No live Paymob credentials or live payment was used. Browser-level queue-worker verification remains an environment/deployment step.

## PayTabs verification (2026-11-02)

- PayTabs adapter suite: 4 passed / 11 assertions; Paymob regression and Sprint 06 reliability suite: 4 passed / 10 assertions.
- Full suite after PayTabs, gateway-plugin, and Integration Playground additions: 35 passed / 10 failed (113 assertions). The 10 failures remain the documented pre-existing login CSRF 419 and Passport token endpoint 500 cases.
- Frontend `npm run type-check`: passed. PHP syntax lint in the Docker PHP 8.3 container and `git diff --check`: passed.
- No live PayTabs credentials or provider API calls were used. A public HTTPS callback and sandbox merchant profile are still required for end-to-end verification.
- Gateway plugin refactor verification: registered Paymob/PayTabs webhook, return, and gateway-admin routes confirmed after clearing the Laravel route cache; PayTabs, Paymob, and Sprint 06 regression suite remained 8 passed / 21 assertions.

## Completed

- Installed and locked Laravel Fortify `v1.41.0` and Spatie Laravel Permission `v6.25.0`.
- Enabled Spatie Teams with `product_id` as the team key and retained the official role/permission tables.
- Added Fortify login/logout, password reset, email verification, secure active-user checks, throttling, password/profile routes, and optional two-factor support.
- Added the interactive `identity:bootstrap-super-admin` command without hardcoded credentials.
- Added the platform `users.is_super_admin` flag so bootstrap works before the first product exists without violating Spatie's non-null Teams pivot schema.
- Added the platform `users.is_admin` flag and separated global Platform Admin access from Super Admin lifecycle privileges.
- Added product context middleware, team resolver switching, permission-cache reset, policies, and product-scoped query paths.
- Added product/user/membership/role/permission CRUD workflows and safe product archival; product-system business identity is not maintained as a Payment-owned company registry.
- Added a Roles directory and product selector create form; role updates/deletes remain product-scoped.
- Added product-scoped user access administration: assign/remove roles and direct permissions through a dedicated UI, with active-membership checks, product-admin authorization, and audit events.
- Added the version-controlled Permission Catalog, idempotent AccessControl seeder, system/product role matrix, reserved future permissions, and role Permission Matrix UI.
- Hardened catalog assignment so only implemented, version-controlled permissions can be assigned; global Security Admin and Operations Admin creation is Super Admin-only, and the last active Super Admin cannot be disabled.
- Updated user creation to initialize Platform Admin, Security Admin, Operations Admin, Product Admin, Custom Role, or protected Super Admin access plus optional direct permissions transactionally.
- Added append-only audit logging through a contract and Eloquent infrastructure service.
- Added a minimal Blade admin UI for the implemented workflows.
- Added an isolated local Docker Compose stack with PHP 8.3, Nginx, MySQL 8.4, and Redis; it uses non-conflicting host ports and project-scoped resources.
- Added the Sprint 02 compatibility migration for users, product companies, memberships, products, and audit subjects without editing the existing Laravel migration.
- Installed official Laravel Passport `v13.10.0` with Composer PHP 8.3 platform compatibility; published and ran the five official OAuth migrations and generated local encryption keys.
- Added the Passport API guard, short-lived Client Credentials configuration, `integration:context` scope, token/API throttling, production HTTPS middleware, request IDs, and standardized API error envelopes.
- Added product API client create/list/status/rotate/revoke/disable workflows, one-time secret display, policy protection, audit events, active-product/client checks, and Passport-backed scope filtering.
- Added `GET /api/v1/integration/context`; product identity comes only from the authenticated OAuth client mapping.
- Added actual Passport integration tests for credentials, expiry, scope denial, revoke/disable, disabled products, isolation, rotation, rate limiting, and secret non-disclosure.
- Added the official TailAdmin Vue MIT design system components, responsive Inertia application shell, theme provider/dark mode, permission-aware sidebar, and Inertia authentication/admin pages for the implemented Sprint 02/03 workflows.
- Migrated dashboard, users, products, companies, product context, roles, memberships, permissions, and API-client presentation responses to Inertia without changing domain/use-case/payment logic.
- Updated README, architecture, database, authentication, authorization, and changelog documentation.

## Verification

- MySQL 8.4 migration status: passed; all default, Phase 1, Sprint 02, and official Passport migrations are applied.
- Fortify route verification: passed; login, logout, password reset, verification, password confirmation, and two-factor routes are registered.
- Secure bootstrap command: passed in isolated MySQL with interactive password confirmation.
- Local Docker stack: passed; Compose config validated, PHP image built, services healthy, fresh migrations completed, and `GET /login` returned `200 OK` through Nginx on port `18080`.
- PHP syntax lint: passed for application/config/route PHP files.
- Composer validation: passed with Fortify, Spatie, and Passport locked; Symfony bridge was pinned to the PHP 8.3-compatible 7.4 line.
- OAuth integration tests: passed, 9 tests / 30 assertions.
- Frontend baseline: `npm run build` was blocked by missing `node_modules`; after installation, `npm run type-check` and `npm run build-only` pass. `npm run build` passes when run with the parallel scripts after the same dependencies are installed.
- Frontend smoke: `GET /login` returned `200`, emitted the Inertia `Auth/Login` page, and generated CSS/JS assets returned `200` through local Nginx.
- Fixed the blank Login page caused by reading `usePage()` before Inertia initialized its page state. `app.js` now reads initial direction from the Inertia setup payload; headless Chrome renders the Login form with no console errors.
- Replaced TailAdmin branding with the Engaz Payment rocket mark and wordmark across authentication and application layouts; removed the remaining TailAdmin promotional sidebar copy.
- Centralized executable migration copies in `database/migrations`; module migration files remain in their owning directories for reference, and duplicate module loading is disabled.
- AccessControl seeder idempotency: passed twice; 25 implemented catalog permissions verified.
- Sprint03 baseline full Laravel suite: 14 passed / 10 failed (59 assertions). The failures were the known login CSRF `419` cases and existing Passport token-endpoint `500` cases; the targeted RBAC suite passed with 6 tests / 35 assertions.
- User-access verification: temporary transactional integration probe confirmed role and direct-permission pivots are written with the selected `product_id`; the transaction was rolled back.
- Added `UserAccessManagementTest` coverage for product role/permission assign/revoke and last-Super-Admin protection: 2 passed.
- Added `UserCreationAccessTest` coverage for Platform Admin, Security Admin, Operations Admin, Product Admin, and Super Admin initialization: 4 passed.
- Pint: passed after formatting `bootstrap/app.php`.
- Initial failing feature probes were fixed: shared controller authorization support, Spatie context cache reset, and Blade layout syntax.

## Sprint 04 completed

- Added immutable `Money`, explicit `PaymentIntent` transitions, safe cancellation/expiry, and provider-evidence requirements for success/failure.
- Added `PaymentAttempt` domain/persistence support and transaction-safe sequential local attempt allocation without provider initiation.
- Added product/client-scoped durable idempotency with canonical hashes, replay, `409` conflicts, leases, and stale-request recovery.
- Added product-scoped payment intent API routes and TailAdmin/Inertia admin list/detail/cancel pages.
- Added created/cancelled/expired/status-changed domain events persisted through the transactional outbox.
- Added payment domain, state-machine, API, database, ERD, architecture, and money ADR documentation.
- Verification: payment unit/feature tests passed (10 tests / 18 assertions); migration, PHP lint, frontend type-check/build, route registration, and `git diff --check` passed.
- Historical baseline full-suite result before the isolated MySQL test environment was added: 24 passed / 10 failed (77 assertions). The current isolated MySQL result is recorded under Sprint 07 verification above.

## Decimal money replacement completed

- Verified all financial tables were empty before the schema change: `payment_intents`, `payment_attempts`, `payment_transactions`, `payment_refunds`, and `reconciliation_items` all contained zero rows.
- Added `2026_10_28_000004_replace_money_with_decimal`, an additive migration changing financial amounts to `DECIMAL(19,4)` and renaming them to `amount`, `expected_amount`, and `actual_amount` while preserving constraints and relationships.
- Replaced integer Money arithmetic with exact decimal-string BCMath arithmetic, currency precision validation, comparison/equality, and exact minor-unit conversion for future adapters.
- Updated payment creation, idempotency hashing, API validation/serialization, admin presentation, DTOs, and regression tests to use string amounts.
- Verification: migration applied; all five financial tables report `DECIMAL(19,4)` columns; decimal/payment tests passed 10 tests / 18 assertions; frontend type-check/build passed; `git diff --check` passed.

## Decimal money risks and exact next steps

1. The old BIGINT migration files remain unchanged historical migrations; only the additive replacement migration changes the current schema.
2. Add provider-adapter tests for exact decimal-to-minor-unit conversion when gateway work is approved.
3. Resolve the pre-existing CSRF and Passport token-endpoint failures before treating the full suite as green.

## Sprint 04 risks and exact next steps

1. Gateway capability contracts, provider adapters, webhook verification, and reconciliation execution require a separate sprint and security review.
2. Add MySQL concurrency/API integration coverage using real Passport clients before enabling payment creation for external products.
3. Add an outbox worker with bounded retries and dead-letter operations; no outbound HTTP is currently implemented.
4. Keep provider references, refunds, and financial reconciliation immutable and product-scoped when their approved sprint starts.

## Known risks and blockers

1. Passport private/public key custody, rotation, and TLS termination remain deployment responsibilities; local keys are not committed.
2. Module migration copies must be kept synchronized with the canonical files if historical migration documentation is changed.
3. OAuth token endpoint throttling is IP-based; resource API throttling is mapped-client based.
4. The admin UI is functional TailAdmin/Inertia presentation; only the unauthenticated Login browser smoke was verified in this closure. Authenticated CRUD, responsive, dark-mode, and checkout browser flows remain deployment-quality follow-up checks.
5. Two-factor setup routes are registered, but end-to-end email delivery and production secret-management review remain deployment tasks.

## Exact next steps

1. Keep `database/migrations` as the only migration execution source; update both the canonical copy and its module reference when changing a historical module migration.
2. Configure production secret management for Passport keys and enforce HTTPS at the trusted proxy/load balancer.
3. Add deployment monitoring for OAuth failures, rate-limit responses, client lifecycle audit events, and key rotation.
4. Add dedicated concurrency tests for context switching, role-cache isolation, and Phase 1 idempotency recovery.
5. Repair or recreate the project-local database migration ledger before authenticated browser verification; do not reset a shared or production database.
6. Run approved Paymob/PayTabs sandbox E2E with dedicated test credentials and a public HTTPS callback, plus the opt-in concurrency harness.
7. Obtain explicit authorization before creating a commit or pushing the reviewed working tree.

## PayTabs local sandbox verification

- The latest HR checkout reached the local PayTabs adapter, but PayTabs returned HTTP 400 with provider code `210` (`Invalid Callback URL`). The generated local callback was `http://engaz.payment:18080/api/v1/webhooks/paytabs`, which is not a publicly reachable HTTPS URL.
- Updated the PayTabs request mapper to honor `PAYTABS_WEBHOOK_URL` and `PAYTABS_REDIRECTION_URL` when configured, while retaining registered-route fallback for local callback simulation. Internal payment method `card` is mapped to PayTabs' `creditcard` value.
- PHP syntax lint passed for the mapper. A provider request must be retried only after configuring public HTTPS callback/return URLs; no payment was marked successful manually.
- Configured the supplied ngrok HTTPS endpoint in the local payment environment, recreated the app container, cleared Laravel caches, and verified both PayTabs URLs are loaded by the running container.
- Fixed the Dashboard product card, which pointed to the removed `/admin/products/{id}/companies` route and caused `Not Found`; it now links to the registered `/admin/products/{id}/payment-intents` page. Vite production build passed and the route is registered.

## Frontend integration notes

- Branch: `feature/admin-dashboard-tailadmin`.
- TailAdmin source was cloned to a temporary directory, compatibility-checked against Vue 3/Tailwind 4/Vite 7, and selected MIT-licensed components/assets were copied into `resources/js` and `public/images`.
- Vue Router is not installed or referenced by the integrated frontend. Inertia `Link`, `router`, and `usePage` are used for navigation, logout, server props, and validation.
- Closure note: browser tooling is available and the `/login` Inertia smoke passed. Authenticated dashboard/checkout flows remain unexecuted because the project-local database migration ledger is inconsistent; no claim is made for those flows.
