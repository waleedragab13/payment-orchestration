# Domain Model Inventory

This is the Milestone 1 conceptual inventory. It is intentionally not a migration specification yet. Names, columns, indexes, and deletion behavior are finalized in Milestone 2 after review.

## Identity and access

- **User** — human dashboard account, activation/security state, verification, and authentication metadata.
- **Role** — named permission bundle, global or product-scoped according to policy.
- **Permission** — an atomic protected action.
- **UserProductMembership** — assignment of a user to a product.
- **ProductRoleAssignment** — a user’s role for one product; the same user may have different roles across products.

## Products and integrations

- **Product** — independent client product with public ULID, unique code, lifecycle status, callback policy, metadata, and webhook signing configuration.
- **Source business identity** — product-system-owned business identity carried by `(product_id, source_subdomain)`; Payment stores the source identifier on each intent and does not own a company registry.
- **OAuthClient** — machine-to-machine client linked to exactly one authorized product scope; secret material is shown once and then stored/revoked securely.

## Currencies and gateways

- **Currency** — ISO 4217 code, display data, minor-unit exponent, and active status.
- **ProductCurrency** — currencies allowed for a product.
- **PaymentGateway** — provider catalog entry and capability declarations.
- **GatewayAccount** — merchant/provider account, environment, encrypted or externally referenced credentials, and status.
- **GatewayAccountCurrency** — currencies supported by an account.
- **ProductGatewayAccount** — product assignment, priority, default flag, and eligibility policy.

## Payments

- **PaymentIntent** — product-facing payment aggregate with public reference, amount/currency, external reference, customer details, lifecycle state, and idempotency identity.
- **PaymentAttempt** — one provider checkout initiation/attempt, including gateway account and external references.
- **FinancialTransaction** — immutable confirmed capture/refund financial record.
- **PaymentStatusHistory** — append-only state transition record with source and correlation data.
- **RefundRequest** — authorized request against an original successful transaction.
- **RefundTransaction** — provider-confirmed refund record, including partial refund amounts.

## Reliability and operations

- **PaymentWebhookEvent** — durable inbound event envelope, verification result, provider identity, deduplication key, and processing outcome.
- **OutboxMessage** — transactional event waiting for delivery.
- **WebhookDelivery** — signed outbound delivery attempt, response, retry schedule, and terminal status.
- **IntegrationLog** — safe provider/product integration diagnostic record.
- **AuditLog** — actor/context/action record with redacted before/after metadata.
- **ReconciliationRun** — scheduled or manual inquiry batch.
- **ReconciliationItem** — one unresolved payment and its inquiry/result history.

## Aggregate boundaries

- PaymentIntent owns payment attempts, status transitions, and the relationship to confirmed transactions; provider adapters do not mutate it directly.
- Refund processing locks the successful captured balance before creating a request/transaction.
- Product owns its companies, OAuth clients, allowed currencies, gateway assignments, and outbound webhook policy.
- GatewayAccount owns provider credentials/configuration and capability-specific validation, never payment authorization.
- WebhookEvent and OutboxMessage are reliability aggregates with unique deduplication keys.

## Money rules

Money is represented as an exact decimal string plus an ISO code and currency minor-unit metadata. The value object validates scale and `DECIMAL(19,4)` storage bounds, uses BCMath for arithmetic/comparison, and never casts monetary values to `float`.
