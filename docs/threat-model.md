# Security Threat Model — Milestone 1

This is the baseline threat model for design review. It must be revisited when the schema, routes, provider adapter, and deployment topology are implemented.

| Threat | Example | Primary controls | Verification |
| --- | --- | --- | --- |
| Cross-product data exposure | CRM user reads a Navi payment by direct ID | Product-scoped queries, policies, explicit context, no caller-selected product scope | Cross-product feature tests and export tests |
| Privilege escalation | Product admin grants Super Admin to self | Protected global permissions, separate global authorization, audit trail | Role-assignment denial tests |
| Replay/double charge | Retried payment request or duplicated provider event | Required idempotency key, request fingerprint, unique event keys, state machine | Idempotency and duplicate webhook tests |
| Forged provider webhook | Attacker posts a successful status | Signature verification, account/reference/amount/currency checks, replay protection | Invalid signature and mismatch tests |
| Unknown provider outcome | Timeout occurs after provider accepted charge | Durable attempt state, inquiry/reconciliation before retry | Timeout/reconciliation integration tests |
| Refund overrun | Concurrent partial refunds exceed capture | Transaction lock and refundable-balance invariant | Concurrent refund test |
| Secret disclosure | Gateway/OAuth/HMAC secret appears in logs or response | Encryption/secret references, one-time secret display, redaction, narrow DTOs | Log/response inspection and security review |
| Money corruption | Float conversion or silent rounding | Decimal strings, Money value object, scale validation, adapter formatting | Money unit tests for precision and exponent |
| Stale authorization context | Queue job inherits another request’s product | Explicit job context, reset middleware/context, product-scoped queries | Sequential request/job isolation tests |
| Outbound webhook abuse | Product callback points at internal network | Approved callback URL policy, TLS, controlled HTTP client, egress restrictions | URL validation and deployment review |
| Sensitive data retention | Raw card data or provider headers retained | Data minimization, redaction, retention policy, encrypted sensitive config | Payload/log fixtures and retention runbook |
| Availability exhaustion | Provider or API is flooded with requests | Per-client rate limits, timeouts, bounded retries, queue limits, circuit policy | Rate-limit and failure-mode tests |

## Security non-negotiables

- The browser redirect never confirms a payment.
- Access tokens, passwords, gateway secrets, card data, and sensitive raw headers are never logged.
- Provider and product webhooks are accepted only after their documented authentication checks.
- Financial state changes are idempotent and auditable.
- Authorization is enforced at query and action layers; hidden frontend controls are not a security boundary.

## Residual risks to resolve

- Production secret storage and rotation mechanism is not selected.
- Exact Paymob signature/replay behavior is unverified.
- Retention and deletion periods for financial, audit, and webhook data require an operations decision.
- Egress/network controls and callback URL ownership validation require deployment design.
