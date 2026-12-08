# Engaz Payment Agent Guide

Before changing the project, read `README.md`, `docs/PROJECT_STATUS.md`, `docs/database-design.md`, and `docs/adr/001-money.md`.

This is one Laravel modular monolith with one primary MySQL database. The canonical migration execution directory is `database/migrations`. Copies remain beside their owning modules under `app/Modules/*/Infrastructure/Database/Migrations` for module ownership/reference, but `DatabaseServiceProvider` does not load those copies to avoid duplicate discovery.

Rules:

- Do not add microservices or duplicate Laravel applications.
- Persist payment amounts as MySQL `DECIMAL(19,4)` strings; currency is ISO `CHAR(3)` with explicit `minor_units` metadata. Use BCMath only; never use PHP floats.
- Do not use `FLOAT` or `DOUBLE` for monetary amounts. Persist financial amounts only as `DECIMAL(19,4)` strings.
- Do not delete historical financial records through cascade deletes.
- Do not hand-write or duplicate Passport migrations; use the official installed package migrations.
- Sprint 06 includes the approved Paymob hosted-checkout, verified webhook, inquiry, reconciliation, and recovery boundaries. Do not add refunds, subscriptions, pricing, or fake success flows; provider confirmation must come from verified callbacks or authoritative inquiry.
- Keep Fortify for human authentication and Spatie Permission as the only RBAC implementation; do not invent parallel auth/permissions schemas.
- Use Passport's official OAuth tables and migrations. `product_api_clients` is only a product-to-client mapping; never store a duplicate client secret.
- Machine clients never use dashboard sessions or Super Admin bypasses. Resolve product context from the authenticated OAuth client and enforce scopes before application work.
- Display client secrets only once at create/rotate. Never log credentials, bearer tokens, or raw provider payloads.
- Preserve the modular dependency direction: Presentation -> Application -> Domain; Infrastructure implements contracts.
- Record actual commands, test results, blockers, and next steps in `docs/PROJECT_STATUS.md`.
- The admin frontend uses Vue 3 + Inertia only. Do not add Vue Router or move business logic into Vue components. Keep server authorization, Fortify endpoints, Spatie permissions, Policies, and Inertia form validation intact.
- TailAdmin-derived code must remain within the repository's MIT-licensed integration scope; do not add premium assets or sample operational data.
- Provider HTTP clients must use bounded timeouts, classify ambiguous outcomes as unknown, never log secrets/raw payloads, and keep outbound product webhook URLs HTTPS-only with SSRF validation.
- PayTabs uses its region-specific HTTPS endpoint, encrypted `server_key`/`profile_id` account configuration, exact major-unit decimal strings for Hosted Payment Page requests, raw-body callback HMAC-SHA256 verification, and a separate sorted-form return verification flow. Browser returns never finalize payments.
- Payment gateways are plugins: `PaymentGatewayServiceProvider` auto-discovers `*GatewayPlugin` classes under `app/Modules/PaymentGateways`. A new gateway must register its adapter, inquiry, webhook verifier/mapper, and provider routes through its own plugin; do not add gateway-specific branches or central imports to checkout, reconciliation, webhook finalization, routes, or retry workflows.
