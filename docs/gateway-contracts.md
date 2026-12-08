# Gateway contracts

The gateway domain exposes small capability contracts:

- `CheckoutGatewayInterface` creates a hosted checkout from `GatewayAccountContext` and `CheckoutContext`.
- `PaymentStatusInquiryInterface` provides authoritative status evidence for recovery/reconciliation.
- `WebhookVerificationInterface` verifies provider signatures.
- `WebhookPayloadMapperInterface` converts verified provider payloads into `VerifiedWebhookResult` data.
- `GatewayDiagnosticsInterface` returns bounded, non-transactional configuration checks without logging credentials or raw provider responses.
- `GatewayManifest` composes the capabilities and public configuration schema for one gateway.

Provider adapters may retain compatibility with the older internal hosted-checkout interface while implementing the new checkout contract. The application layer calls only the registry/manifest contract.

Errors must be categorized using `GatewayErrorCategory`; timeouts and ambiguous provider outcomes remain unknown and must not be reported as success. HTTP clients use bounded timeouts and must not log credentials, bearer tokens, or raw provider responses.
