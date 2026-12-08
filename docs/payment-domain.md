# Payment Core Domain

Sprint 04 implements the product-scoped payment core without a gateway provider.

## Aggregates

- `PaymentIntent` is the aggregate root. Its amount/currency, product ownership, source subdomain, external reference, metadata, expiry, and status are fixed at creation.
- `PaymentAttempt` is a separate concept. It copies the intent amount/currency, references an assigned product gateway account, and receives a sequential number. `PreparePaymentAttempt` only creates the local record; it does not initiate checkout.
- `Money` is an immutable decimal-string value object. It validates `currencies.minor_units`, fits the persisted `DECIMAL(19,4)` range, requires matching ISO currency codes for arithmetic, and uses BCMath for arithmetic/comparison.

## Boundaries

Product identity comes from the authenticated Passport client mapping. Company and currency lookups are product-scoped. OAuth scopes are checked before the use case. Admin screens use human-session Policies and do not inherit machine-client privileges.

## Idempotency

Creation requires `Idempotency-Key`. The canonical request body is SHA-256 hashed after recursive associative-key sorting. MySQL uniquely namespaces `(product_id, client_scope, key)`. A completed row replays its safe response, a hash mismatch returns `409`, an active lease returns `409`, and an expired processing lease can be recovered. No token, secret, or sensitive header is stored.

## Events and auditability

Created, cancelled, expired, and status-changed events are persisted to the transactional outbox with stable deduplication keys. Status history is separate from audit logs. Outbox delivery is at-least-once and outbound HTTP is intentionally absent.

## Not implemented

Paymob/provider adapters, hosted checkout, webhook verification, refunds, subscriptions, and payment success from an untrusted caller are not part of this sprint.

## Amount contract

Payment amounts are supplied and returned as JSON strings, for example `"2500.00"`. Positive payment creation is enforced independently from the value object, which also supports zero and negative values for domain calculations. Future gateway adapters may call the exact `toMinorUnitsString()` conversion; no provider conversion exists in this sprint.
