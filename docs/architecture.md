# Architecture

## Decision summary

The platform is a modular monolith: one Laravel application, one primary MySQL database, and explicit domain modules. Modules communicate through application use cases, typed contracts, domain events, and shared value objects. A module must not reach into another module’s infrastructure implementation or tables through ad-hoc queries.

The strict implementation rules for controllers, use cases, domain objects, infrastructure, repositories, jobs, listeners, providers, transactions, money, and testability are recorded in [Mandatory Architecture Rules](architecture-rules.md). Every later milestone must pass those rules before approval.

This keeps payment state, authorization, and auditability in one transactional boundary while allowing gateway adapters and notification delivery to evolve independently.

## Module boundaries

| Module | Owns | Must not own |
| --- | --- | --- |
| Identity | Human users, sessions, account status, password/2FA lifecycle | Product business data or gateway credentials |
| AccessControl | Roles, permissions, product assignments, authorization context | Payment state transitions |
| Products | Product lifecycle and product configuration | Gateway provider behavior |
| Integrations | OAuth clients and product-facing API policy | Human dashboard sessions |
| Currencies | ISO currency reference data and precision policy | Exchange rates or conversion |
| PaymentGateways | Gateway catalog, merchant accounts, capabilities, routing eligibility | Payment business state |
| Payments | Payment intents, attempts, transactions, refunds, state history | Provider-specific HTTP/signature details |
| Notifications | Outbox messages, delivery attempts, signing, retry policy | Confirmation of provider payments |
| Audit | Security and business audit records, correlation metadata | Source-of-truth business aggregates |
| SharedKernel | IDs, money value object, clocks, correlation IDs, safe metadata rules | Generic repositories or business workflows |

## Layering

Each module may use Domain, Application, Infrastructure, and Presentation layers. Controllers and jobs call application use cases. They do not contain payment rules, provider branching, or broad model queries. Infrastructure dependencies are injected behind narrow interfaces.

## Dependency direction

```text
Presentation -> Application -> Domain
Infrastructure -> Application/Domain contracts
SharedKernel -> no feature module
```

The Payments module depends on gateway capability contracts, not on Paymob classes. A Paymob adapter depends on the gateway HTTP client and implements those contracts. Notifications consume confirmed domain events/outbox records and cannot change a confirmed transaction back to pending.

## Main request flow

```text
Product backend -> OAuth client credentials -> authenticated product context
  -> CreatePayment use case -> idempotency record + payment intent
  -> gateway eligibility + account routing -> gateway checkout adapter
  -> payment attempt -> hosted checkout URL

Provider webhook -> provider/account resolution -> signature and replay checks
  -> durable webhook event -> idempotent processor -> payment state + transaction
  -> outbox event -> signed product notification with retries
```

The redirect is a user-experience event only. It cannot confirm a payment.

## Sprint 05–06 reliability flow

Hosted checkout calls a gateway capability adapter only after the local intent and attempt are locked. A timeout is persisted as `unknown`. Provider callbacks are verified and deduplicated before the payment use case changes state. Inquiry, reconciliation, and recovery are separate application workflows; an authoritative result must match the recorded provider reference, merchant integration, currency, and exact decimal amount. Product webhooks are emitted from the outbox asynchronously with endpoint validation, bounded retry history, and dead-letter visibility.

Payment gateways use a plugin boundary. `PaymentGatewayServiceProvider` discovers `*GatewayPlugin` classes under `PaymentGateways`, and each plugin registers its adapter, inquiry service, webhook verifier/mapper, and provider routes. Paymob and PayTabs therefore live beside one another without a central provider import list or provider-specific branches in checkout, reconciliation, recovery, webhook finalization, transaction, status-history, and outbox workflows. A future gateway adds its own plugin and infrastructure/presentation files; the shared payment core remains unchanged.

## Data isolation rule

The authenticated human or OAuth client establishes a product context. Every product-owned read and write is scoped by that context, and action authorization is checked separately. A product ID supplied by a caller is never accepted as proof of access. Queue jobs carry an explicit immutable context identifier and must not rely on stale request state.

## Operational boundaries

- Synchronous request work creates durable intent/attempt records and returns quickly.
- Webhook receipt persists first; processing may be queued after persistence.
- Notification delivery is asynchronous and retryable.
- Reconciliation is scheduled and resolves unknown outcomes through provider inquiry where supported.
- Financial records are append-only after confirmation; corrections use compensating records such as refunds.

## Not in Phase 1

Pricing, plans, subscriptions, invoices, tax, wallets, currency conversion, payouts, and bank transfers are intentionally outside these module boundaries.

## Sprint 02 implementation

Identity is integrated through Laravel Fortify. The module owns the active-user gate, Fortify configuration, password/bootstrap use cases, and the interactive `identity:bootstrap-super-admin` command. Public registration is disabled; user creation is an authenticated Super Admin workflow.

AccessControl uses the official Spatie Permission models/tables with Teams enabled and `product_id` configured as the team foreign key. `ResolveProductContext` validates membership or the global Super Admin role, sets the Spatie team resolver, clears permission cache/relations, and clears the context after the request. Policies remain separate from query scoping so product isolation is checked twice.

Products exposes application use cases for creation, update, archival, and company management. Controllers only translate HTTP requests into DTOs/use-case calls. Archived products and companies remain stored; deletion is represented by lifecycle status where historical references may exist.

Audit exposes an `AuditLogger` contract and an Eloquent implementation. Sensitive workflows call the contract, while `AuditLog` rejects updates/deletes at the application model boundary. Audit persistence is deliberately append-only; database retention and archival are operational policies for a later deployment decision.

The current admin UI is a minimal Blade surface over these workflows. It is intentionally not a final product design system and does not expose payment operations.

## Sprint 03 integration implementation

Passport is installed from the official package and its published migrations own `oauth_clients`, `oauth_access_tokens`, `oauth_auth_codes`, `oauth_refresh_tokens`, and device-code storage. The application does not duplicate or alter those tables. Passport's API guard is separate from the Fortify `web` session guard.

Product API clients use Client Credentials only. `product_api_clients` maps one Passport client UUID to exactly one active Product and stores scopes, lifecycle state, expiry, rotation version, and last use; it never stores a secret. The create/rotate use cases return the plain secret only for the current response. Revoke, disable, and rotation revoke existing Passport access tokens.

The integration request pipeline is:

```text
Request ID -> HTTPS (production) -> Passport bearer validation
  -> product_api_clients active mapping -> product active check
  -> client-scoped rate limit -> Passport token scope + mapping scope check
  -> thin context controller -> safe metadata only
```

The product is derived from the authenticated Passport client mapping. Body/header product identifiers are not authorization inputs. The machine-client pipeline does not consult dashboard sessions, Spatie roles, or the global Super Admin gate. Admin lifecycle actions remain behind the existing human session, product context, policy, and audit logger.

The first protected endpoint is `GET /api/v1/integration/context` with scope `integration:context`. Access tokens default to ten minutes and Client Credentials does not issue refresh tokens. OAuth token requests are IP-throttled; protected resource requests are throttled by mapped client identity. Production HTTPS enforcement is configured for Passport and integration routes.

## Sprint 04 payment core implementation

`Payments` now owns an immutable `PaymentIntent` aggregate, a separate `PaymentAttempt` concept, explicit status transition rules, payment status history, and safe domain events. `PreparePaymentAttempt` only allocates a local sequential attempt against an active product gateway-account assignment; it never calls a provider.

Payment creation is performed by a focused use case. MySQL is the source of truth for idempotency: `(product_id, client_scope, key)` is unique, the request hash is canonical SHA-256, and a row lock plus lease supports replay, conflict detection, concurrent-request rejection, and recovery after an interrupted request. The payment intent row lock serializes attempt-number allocation per intent. State changes and outbox records are committed in the same transaction; outbound HTTP is not performed in that transaction.

The public API is limited to create/list/show/cancel payment intents and is protected by the authenticated Passport client, product mapping, and explicit OAuth scopes. Admin pages use the existing human session and Policies separately. Provider references, webhooks, refunds, and reconciliation execution remain outside Sprint 04.
