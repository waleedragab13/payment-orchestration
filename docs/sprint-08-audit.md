# Sprint 08 Audit — Gateway Accounts Management

## Closure update

The audit findings below were resolved in the current implementation. Gateway administration is now global under `/admin/gateways` and `/admin/gateway-accounts`; product assignments remain routing data only. Product admins no longer receive gateway-account permissions, secrets remain encrypted/masked, and Paymob/PayTabs diagnostics use bounded local checks. The full isolated MySQL suite is 66 passed / 185 assertions.

## Existing implementation

- `PaymentGatewayServiceProvider` auto-discovers trusted `*GatewayPlugin` classes under `app/Modules/PaymentGateways` and registers manifests, adapters, inquiry services, webhook mappers/verifiers, and provider routes.
- `GatewayRegistry` exposes public manifest metadata and shared checkout/inquiry/webhook contracts. Paymob and PayTabs already implement the common plugin boundary.
- The existing `payment_gateway_accounts` schema stores encrypted credentials/configuration, gateway/environment/status, and a merchant reference. `gateway_account_currencies` and `product_payment_gateway_accounts` already model supported currencies and product assignments.
- `GatewayAccountResolver` selects active accounts by product, gateway, currency, assignment, routing priority, and default flag. Payment attempts retain the selected account ID.
- `AdminGatewayAccountController` currently creates product-assigned accounts, rotates one secret, toggles status, and runs local completeness diagnostics from `/admin/products/{product}/gateways`.
- `Admin/Products/Gateways.vue` provides a product-scoped create/list/rotate/diagnose UI.
- Credentials are encrypted with Laravel `Crypt`, hidden on the Eloquent model, and omitted from the public account response; however, decrypted configuration is currently returned to the UI and account administration is product-scoped.
- Audit logging exists for save, credential rotation, and status changes. There is no edit workflow, global account catalog, account detail page, product-assignment management, or diagnostic contract.
- The permission catalog currently has `gateway-accounts.view/create/update/disable`; `product-admin` receives all of them, which is not acceptable for Engaz merchant-secret access.

## Missing requirements

- Global Engaz-owned gateway catalog and account management routes/pages.
- Safe catalog metadata for supported environments, capabilities, schema rules, and provider-specific region/currency metadata.
- Account display name, provider account identifier, country/region, and explicit configuration validation rules.
- Global list/search/filter/pagination/detail/edit workflows independent of a customer product or subdomain.
- Separate product-assignment and supported-currency management with authorization checks.
- Write-only credential editing that preserves omitted secrets and explicit credential rotation/removal semantics.
- Global RBAC permissions and policy enforcement that prevent product administrators from viewing or changing merchant secrets.
- A provider diagnostic contract with bounded HTTP checks, unsupported-result handling, sanitized results, and no real charge.
- Tests for account lifecycle, assignments, metadata validation, secret masking/encryption/rotation, RBAC, diagnostics, and resolver restrictions.

## Required schema changes

- Add nullable/backfillable account metadata columns to `payment_gateway_accounts`: `display_name`, `provider_account_identifier`, and `region`/`country_code` as appropriate for gateway metadata.
- Preserve the existing merchant reference and encrypted credential/configuration columns for compatibility with the current adapters.
- Add uniqueness for the Engaz account identity where needed without tying accounts to a product or `source_subdomain`.
- Keep product assignments and currency assignments in their existing relationship tables; do not introduce per-subdomain merchant accounts.
- Use additive canonical migrations only under `database/migrations`; do not alter official Passport migrations or delete historical financial records.

## Security risks

1. Product-scoped gateway routes currently allow a product administrator with `gateway-accounts.*` permission to access merchant-account administration. The permissions must become global and restricted to authorized global roles.
2. `publicAccount()` currently returns decrypted configuration values. Configuration may contain provider identifiers and URLs, but secrets must never be returned; all fields must be classified and redacted in the public projection.
3. Generic manifest schemas are currently validated only for required fields and basic input shapes. Validation must reject unknown keys, enforce field rules, and use trusted registry metadata only.
4. Diagnostics must not treat populated fields as proof of provider operation, must use bounded timeouts, and must never log credentials or raw provider responses.
5. Account status and assignment changes must not mutate already-created payment attempts or silently reroute an in-flight checkout.

## Planned implementation

1. Extend the manifest contract with safe public metadata, field validation, supported environments, and an optional diagnostic capability.
2. Add the additive account metadata migration and encrypted account configuration classification.
3. Introduce application services for account create/update/status, credential rotation, currency/product assignment, and diagnostics. Keep controllers thin and gateway-agnostic.
4. Move account administration to global authenticated admin routes and enforce global permissions/policies. Preserve the existing product resolver for payment execution only.
5. Build catalog, account list/detail/edit, assignment, rotation, and diagnostics Inertia pages using the existing Vue/TailAdmin system.
6. Remove gateway-account permissions from `product-admin` and add the approved global account-management permissions to the appropriate global roles.
7. Add MySQL feature/security tests and keep Paymob, PayTabs, payment-core, plugin, and gateway-security regression coverage green.
8. Update release documentation with exact commands, counts, and sandbox/browser blockers.

## Acceptance tests

- Trusted installed plugins expose safe catalog metadata; arbitrary database class names are never instantiated.
- Two accounts can exist for the same gateway and environment with deterministic identity and independent credentials.
- Accounts can be created, edited, activated/deactivated, viewed, assigned to multiple products, and assigned supported currencies without requiring a product or subdomain at creation.
- Unknown gateway fields, invalid regions/currencies, unsupported environments, and incomplete required values are rejected server-side.
- Credentials are encrypted at rest, masked in all responses/audit records/logs, preserved when omitted during edit, and shown only through explicit one-time rotation/create flows.
- Product administrators cannot access global account pages, account secrets, diagnostics, or credential rotation solely from product assignment.
- Disabled accounts cannot be selected for new checkout attempts; existing attempts retain their account ID.
- Resolver selection is product/gateway/currency/environment scoped, deterministic, and never silently arbitrary.
- Diagnostics use provider capabilities, bounded timeouts, safe unsupported responses, and never create a charge.
- Existing Paymob/PayTabs contract, webhook, inquiry, payment-core, and plugin-discovery tests remain green.
