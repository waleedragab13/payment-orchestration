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
| Integrations | OAuth clients, external product companies, product-facing API policy | Human dashboard sessions |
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
