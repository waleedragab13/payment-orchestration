# Phase 1 Entity Relationship Diagram

The diagram is the conceptual ERD for the migrations in this task. Passport-owned tables are intentionally omitted until the official package is installed and its migrations are available.

```mermaid
erDiagram
    USERS ||--o{ USER_PRODUCT_ACCESS : assigned
    PRODUCTS ||--o{ USER_PRODUCT_ACCESS : grants
    PRODUCTS ||--o{ PRODUCT_CURRENCIES : allows
    CURRENCIES ||--o{ PRODUCT_CURRENCIES : permitted
    PRODUCTS ||--o{ PRODUCT_GATEWAY_ACCOUNTS : routes
    PAYMENT_GATEWAYS ||--o{ PAYMENT_GATEWAY_ACCOUNTS : provides
    PAYMENT_GATEWAY_ACCOUNTS ||--o{ PRODUCT_GATEWAY_ACCOUNTS : shared
    CURRENCIES ||--o{ GATEWAY_ACCOUNT_CURRENCIES : supported
    PAYMENT_GATEWAY_ACCOUNTS ||--o{ GATEWAY_ACCOUNT_CURRENCIES : supports
    PRODUCTS ||--o{ PRODUCT_API_CLIENTS : authorizes
    ROLES ||--o{ MODEL_HAS_ROLES : assigns
    PERMISSIONS ||--o{ ROLE_HAS_PERMISSIONS : grants
    PRODUCTS ||--o{ ROLES : scopes
    PRODUCTS ||--o{ MODEL_HAS_ROLES : scopes
    PRODUCTS ||--o{ MODEL_HAS_PERMISSIONS : scopes
    PRODUCTS ||--o{ PAYMENT_INTENTS : owns
    PAYMENT_INTENTS ||--o{ PAYMENT_ATTEMPTS : retries
    PAYMENT_ATTEMPTS ||--o{ PAYMENT_TRANSACTIONS : captures
    PAYMENT_TRANSACTIONS ||--o{ PAYMENT_REFUNDS : refunds
    PAYMENT_INTENTS ||--o{ PAYMENT_STATUS_HISTORY : records
    PAYMENT_INTENTS ||--o{ PAYMENT_WEBHOOK_EVENTS : receives
    PAYMENT_INTENTS ||--o{ RECONCILIATION_ITEMS : reconciles
    RECONCILIATION_RUNS ||--o{ RECONCILIATION_ITEMS : contains
    OUTBOX_MESSAGES ||--o{ WEBHOOK_DELIVERIES : delivers
    PRODUCTS ||--o{ OUTBOX_MESSAGES : emits
    PAYMENT_GATEWAY_ACCOUNTS ||--o{ PAYMENT_WEBHOOK_EVENTS : receives
    PAYMENT_GATEWAY_ACCOUNTS ||--o{ RECONCILIATION_RUNS : reconciles
```

`RECONCILIATION_ITEMS.payment_intent_id` is nullable so a provider-only unmatched transaction can be retained with its provider reference and later matched. All financial amount columns use `DECIMAL(19,4)` decimal strings with non-negative checks where the business record represents an amount rather than a signed adjustment. Product ownership is enforced with composite foreign keys for intent, attempt, transaction, refund, and status-history relationships. Payment intents retain the source system's `source_subdomain` as a business reference; no Payment-owned company table exists.

Gateway accounts are Engaz-owned shared credentials. `product_payment_gateway_accounts` and `gateway_account_currencies` only control routing eligibility; they do not duplicate provider secrets. Current credentials and short-lived previous credentials are encrypted application values, and account identifiers/display metadata are non-secret.

Sprint 04 runtime additions are application/domain concerns over these tables: `idempotency_keys` is namespaced by product and authenticated client scope; `payment_status_history` records every accepted transition; and `outbox_messages` records `PaymentIntentCreated`, `PaymentIntentCancelled`, `PaymentIntentExpired`, and `PaymentIntentStatusChanged` atomically with the intent update. Attempt-number allocation is serialized by the parent `payment_intents` row lock and protected by its unique constraint.
