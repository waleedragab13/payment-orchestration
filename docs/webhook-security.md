# Webhook Security Baseline

## Inbound provider webhooks

1. Resolve the provider and gateway account using trusted routing information, not a caller-selected account.
2. Verify the provider signature using the provider’s official method before interpreting the event.
3. Validate payment reference, provider account, amount, currency, and expected event shape.
4. Apply replay protection where provider support allows it (timestamp window, event ID, or signed nonce).
5. Persist the envelope only according to a documented redaction/retention policy; never persist card data, secrets, or access tokens.
6. Deduplicate using a provider/account-scoped event identity.
7. Acknowledge after durable persistence, then process idempotently, usually in a queue.
8. Record verification and processing outcomes with correlation IDs.

Invalid signatures, mismatched amounts/currencies, unknown references, and conflicting terminal events must not mark a payment successful. Unknown outcomes are reconciled or inquired into before a new charge is considered.

## Outbound product webhooks

Outbound events are created through a transactional outbox after the payment transaction commits. Each delivery includes a unique event ID and is signed with the product’s current HMAC secret. Secret rotation must support a documented overlap window. Delivery retries use bounded exponential backoff with jitter and end in a failed/dead-letter state suitable for manual redelivery.

Consumers must deduplicate by event ID and query payment status when needed. A failed notification cannot undo a confirmed payment.

## Logging rules

Log event IDs, provider/account identifiers, outcome categories, timing, and correlation IDs. Redact secrets, Authorization headers, signatures where sensitive, card/payment credentials, and untrusted payload fields that are not required for diagnosis.
