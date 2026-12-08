# Phase 1 Database Design

This document describes the Phase 1 schema migrations plus the Sprint 02 Identity/RBAC/Product additions, Sprint 03 OAuth integration, and Sprint 04 payment-core additions. Passport-owned tables remain delegated to the official Passport package.

## Migration layout

`database/migrations` is the canonical execution directory and contains the collected Laravel, module, and official Passport migration files. Copies remain in each owning module under `Infrastructure/Database/Migrations` so ownership is visible beside the module code. `DatabaseServiceProvider` intentionally does not load those module copies; only the canonical directory is discovered by Laravel.

## Storage rules

- Primary database: MySQL 8.
- Payment amounts: MySQL `DECIMAL(19,4)` persisted as exact decimal strings; never `FLOAT` or `DOUBLE`.
- Currency: ISO 4217 `CHAR(3)` plus `currencies.minor_units`.
- Public identifiers use ULIDs where external references are exposed.
- JSON fields contain safe, bounded metadata only; secrets and card data are excluded.
- Historical financial rows are not cascade-deleted.
- MySQL `CHECK` constraints are added with explicit `ALTER TABLE` statements after table creation because the current Laravel schema builder does not expose a portable `Blueprint::check()` method.

## Entity inventory

| Area | Tables | Important constraints |
| --- | --- | --- |
| Identity | `users`, `sessions`, `password_reset_tokens` | Laravel tables plus ULID/public identity, active status, and Fortify 2FA columns |
| AccessControl | `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, `user_product_access` | Official Teams shape: permissions global, roles nullable `product_id`, assignments require `product_id`; global role uniqueness is normalized for MySQL NULL semantics |
| Products | `products` | Product code/public ULID unique; payment intents store the source subdomain supplied by the product system |
| Currencies | `currencies`, `product_currencies`, `gateway_account_currencies` | ISO code unique; explicit minor-unit exponent |
| Integrations | `product_api_clients` | Product-to-Passport-client mapping only; no duplicate secret storage |
| Gateways | `payment_gateways`, `payment_gateway_accounts`, `product_payment_gateway_accounts` | Shared accounts, environment/status, encrypted config, priority/default routing |
| Payments | `payment_intents`, `payment_attempts`, `payment_transactions`, `payment_refunds`, `payment_status_history` | DECIMAL(19,4) amounts, scoped provider references, immutable transaction rows |
| Reliability | `idempotency_keys`, `payment_webhook_events`, `outbox_messages`, `inbox_messages`, `webhook_deliveries` | Deduplication keys, retry state, and bounded delivery history |
| Operations | `audit_logs`, `integration_logs`, `reconciliation_runs`, `reconciliation_items` | Correlation IDs, safe metadata, reconciliation evidence |

## Deletion policy

Products are archived. Product-owned financial records, payment attempts, transactions, refunds, webhook events, outbox messages, audit logs, and reconciliation records use restrictive foreign keys or no destructive foreign key. Operational membership/configuration rows may be removed only when they do not own historical financial records.

## Table catalog

The following catalog records the important columns and local constraints. All tables also use the timestamps shown in their migration unless noted otherwise.

### Identity and access

- `sessions` (existing Laravel migration): string `id`, nullable `user_id`, IP address, user agent, payload, last activity; indexed user and activity fields.
- `password_reset_tokens` (existing Laravel migration): email primary key, token, created timestamp.
- `users` (existing Laravel migration plus Sprint 02 compatibility migration): numeric ID, public ULID, name/email/password, active flag, email verification, remember token, optional Fortify 2FA fields, timestamps.
- `roles`: `id`, nullable `product_id` team key, `name`, `guard_name`; a generated `product_scope_key` normalizes NULL to zero for global-role uniqueness, with product index.
- `permissions`: global `id`, `name`, `guard_name`; unique `(name, guard_name)` as in the official Teams migration. Permissions are not product-owned.
- `role_has_permissions`: `(permission_id, role_id)` primary key with cascading configuration FKs.
- `model_has_roles`: role, required product team, polymorphic model type/id; official Teams primary key `(product_id, role_id, model_id, model_type)` and model lookup index.
- `model_has_permissions`: permission, required product team, polymorphic model type/id; official Teams primary key `(product_id, permission_id, model_id, model_type)` and model lookup index.
- `user_product_access`: user/product assignment, nullable `assigned_by`, status, unique `(user_id, product_id)`, product/user and product/status indexes. Membership status is the explicit product-access boundary.

### Products and currencies

- `products`: numeric `id`, unique ULID `public_id`, unique code, name/description, lifecycle status, callback URL JSON, encrypted webhook secret, secret version, metadata, `archived_at`; status/archival index.
- Products are identified by their product record; business/customer identity remains owned by the originating product system and is represented on payment intents by `source_subdomain`.
- `currencies`: ISO `code` primary key, name, symbol, `minor_units`, active flag; active/code index and minor-unit check.
- `product_currencies`: product/currency composite primary key with restrictive FKs.

### Gateway and integration configuration

- `payment_gateways`: id, public ULID, unique code, name, status, capabilities JSON, metadata; status check.
- `payment_gateway_accounts`: id, public ULID, display name, provider account identifier, gateway FK, merchant reference, sandbox/production environment, optional region, status, encrypted current credentials/configuration, encrypted previous credentials with expiry for in-flight callback grace, or secret reference, metadata; unique gateway/reference/environment and provider/environment eligibility indexes.
- `gateway_account_currencies`: account/currency composite primary key with restrictive FKs.
- `product_payment_gateway_accounts`: product/account assignment, priority, default flag, status; unique product/account and routing index.
- `product_api_clients`: id, public ULID, product FK, globally unique Passport client UUID, name, permitted scopes, status (`active`, `disabled`, `revoked`, `expired`), revocation/disable/use/rotation/expiry timestamps, credential version, and metadata. Product/status/revocation and client/status indexes support isolation and lifecycle queries. Secrets remain only in Passport's official `oauth_clients.secret` storage, which is hidden and hashed by Passport.

### Payment records

- `payment_intents`: id, public ULID, product FK, source subdomain, external reference, positive `amount DECIMAL(19,4)`, currency, lifecycle status, description/customer/metadata, expiry and terminal timestamps. The authenticated OAuth client supplies product scope; the source business identity is stored as a reference and is not resolved through a Payment-owned company registry.
- `payment_attempts`: product/intent/account FKs, attempt number, positive `amount DECIMAL(19,4)`, currency, status, provider references, checkout URL, safe request/response metadata, timing and failure fields; composite FKs require the gateway account to be assigned to the intent's product.
- `payment_transactions`: product/intent/attempt/account FKs, transaction type, positive `amount DECIMAL(19,4)`, currency, provider reference, occurrence time, metadata; immutable `created_at` only and scoped provider uniqueness.
- `payment_refunds`: product/intent/original transaction/account/user FKs, positive `amount DECIMAL(19,4)`, currency, refund status, provider refund reference, reason, metadata, request/completion timestamps; composite ownership FKs and scoped provider uniqueness. Aggregate refundable balance remains an application transaction/lock invariant.
- `payment_status_history`: product/intent FK, old/new status, source, correlation/provider event identifiers, metadata, created timestamp; product-scoped history index.

### Reliability and operations

- `idempotency_keys`: product FK, client namespace, key, request hash, status, optional intent FK, lock token/lease, attempt/recovery timestamps, cached response, error/expiry fields; unique `(product_id, client_scope, key)`. Hash conflicts are rejected by the application, active leases return `409`, and stale leases can be recovered. The client namespace prevents replay across OAuth clients while preserving product isolation.
- `payment_webhook_events`: ULID, gateway account and optional product/intent FKs, nullable provider event ID, canonical deduplication key/source, payload hash, signature flag, processing status/attempts, sanitized payload, error/timing fields; unique account/dedup key. Payload fingerprints cover providers without stable event IDs.
- `outbox_messages`: event ULID, product FK, unique deduplication key, aggregate identity, event type/payload, delivery status, attempts/max attempts, availability/last attempt/dead-letter fields; status/availability and product/event indexes.
- `inbox_messages`: optional product FK, source/message ID, payload hash, processing status/timestamps/errors; unique `(source, message_id)` and product/status index.
- `webhook_deliveries`: outbox/product FKs, event ID, endpoint, delivery status/attempts, response status/safe body, retry/error/delivered timestamps; unique outbox/product and product/status/retry index.
- Sprint 06 adds an endpoint hash so one outbox event can be delivered to multiple product callback URLs without duplicate rows. Outbox and delivery status/retry/dead-letter timestamps are updated independently and retained for operations review.
- `audit_logs`: optional actor/product FKs, action, subject type/ID, correlation/request IDs, network fields, safe metadata and redacted before/after values; product/action/time, actor/time, subject, and correlation indexes. Application models reject updates and deletes.
- `integration_logs`: optional product/account FKs, integration/direction/event, correlation, status, HTTP status, duration, safe request/response, error fields; integration/status/time and product/correlation indexes.
- `reconciliation_runs`: ULID, gateway account/user FKs, status, period, timing, counters, summary; gateway/status/time index.
- `reconciliation_items`: run/optional product/payment/attempt FKs, nullable `expected_amount` and `actual_amount` as `DECIMAL(19,4)`, currency, provider status/reference/type/time, resolution, details; unique run/payment and run/provider reference, and supports `provider_only` unmatched gateway rows.

## OAuth dependency verification

Passport `v13.10.0` is installed with Laravel `12.70.2` and PHP 8.3 compatibility locked through Composer's platform setting. The five official Passport migrations are published by `install:api --passport` and executed unchanged. Passport keys are generated with `passport:keys`; key files are ignored by Git. `product_api_clients.oauth_client_id` is a mapping string because Passport owns the OAuth client UUID lifecycle; no duplicate FK or secret column is introduced.

Spatie Permission `v6.25.0` is installed and configured with the official Teams migration shape: global permissions, nullable product-scoped roles, and required `product_id` on model assignment pivots. Passport and Spatie schemas remain separate. The custom integration scope repository filters Client Credentials scopes against the active product mapping before token issuance, while route middleware rechecks the scope at resource access time.

Spatie Permission `v6.25.0` is installed and configured with the official Teams migration shape: global permissions, nullable product-scoped roles, and required `product_id` on model assignment pivots. Passport is installed separately through its official tables; no Passport tables or secrets are duplicated here.

## Decimal money representation

The additive migration `2026_10_28_000004_replace_money_with_decimal` changes `amount_minor` to `amount` on payment intents, attempts, transactions, and refunds; it changes reconciliation `expected_amount_minor`/`actual_amount_minor` to `expected_amount`/`actual_amount`. All are `DECIMAL(19,4)`. Existing migrations remain immutable historical records, and the verified current financial tables had no rows, so no conversion pipeline was required. `Money` accepts decimal strings only, validates scale against `currencies.minor_units` (0–4), and uses BCMath for arithmetic/comparison.
