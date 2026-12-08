# Business Requirements — Phase 1

## Goal

Provide a central, auditable payment gateway layer that lets multiple independent products create and track payments without sharing product data or gateway credentials.

## In scope

- Secure dashboard authentication and account security.
- Product-scoped RBAC and data isolation.
- Product CRUD, company registration, and OAuth2 client credentials.
- Currency reference data and exact decimal money handling.
- Gateway catalog, merchant accounts, capabilities, routing, and assignments.
- Payment intents, attempts, hosted checkout, provider webhooks, transactions, and refunds where supported.
- Signed product notifications, retries, delivery history, audit logs, integration logs, and reconciliation.
- Admin monitoring and automated tests.

## Explicitly excluded

Pricing engines, plans, packages, subscriptions, trials, subscription contracts, invoices, tax calculation, wallets, internal balances, payouts, bank transfers, and automatic currency conversion.

## Business invariants

1. A payment belongs to the product identified by authenticated credentials, not a caller-supplied product ID.
2. A source business identity is scoped by `(product_id, source_subdomain)`; Payment receives this identifier from the product system and does not maintain a separate company registry.
3. A payment request requires an `Idempotency-Key`; the same key and payload cannot create two payment intents.
4. Reusing an idempotency key with a different request fingerprint is rejected.
5. Amounts are exact decimal strings and are never converted through floating point.
6. Persisted payment amounts use `DECIMAL(19,4)` decimal strings. Unsupported currency precision or storage bounds are rejected, never silently rounded.
7. A gateway account must be authorized for the product, currency, environment, and requested capability.
8. A confirmed payment has an immutable capture/financial transaction.
9. Refunds reference a successful transaction and cannot exceed the refundable balance, including concurrent requests.
10. Verified provider events are processed idempotently; duplicate and reordered events must not double-apply money.
11. Product notification failure never rolls back a confirmed payment.
12. Archiving a product preserves its financial history.

## Trust boundaries

The product backend is trusted to submit the authorized amount because pricing is excluded from Phase 1. The platform authenticates the product, validates limits and currency/gateway eligibility, and records the supplied amount; it does not calculate product pricing.

The payment provider is authoritative for provider outcome, subject to signature, account, reference, amount, and currency validation. The customer browser is not authoritative.

## Required auditability

Every security-sensitive credential, authorization, payment, refund, webhook, notification, and reconciliation action must have a correlation ID, actor/context where applicable, timestamp, target, action, and safe metadata. Secrets, tokens, passwords, card data, and raw sensitive headers are excluded from logs.

## Acceptance gates

No milestone is complete until its behavior has tests, operational documentation, an explicit list of assumptions, and a report of commands/tests actually executed. A capability not verified against official provider documentation must be labeled unverified and must not be presented as production-ready.
