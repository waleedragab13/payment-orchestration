# Gateway Adapter Design

## Goal

Adding a provider must not require provider-specific branches in payment controllers or core payment use cases. Payment application code depends on small capability contracts and a registry resolves an adapter for an eligible gateway account.

## Capability contracts

Use separate contracts for hosted checkout creation, webhook signature verification and event parsing, payment status inquiry, refund creation, and optional cancellation/capture capabilities.

An account declares supported capabilities. Unsupported operations fail as a domain-level capability error before an external call. An adapter may implement multiple capability contracts, but no core use case depends on a provider class.

## Adapter responsibilities

An adapter translates between the internal Money value object/payment DTOs and the provider format. It owns provider authentication, endpoint details, response mapping, timeout classification, signature verification, and provider error normalization. It does not decide product authorization, idempotency policy, refund balance, or payment state transitions.

## Registry and selection

The gateway registry maps a stable gateway code to an adapter factory. Routing selects only accounts assigned to the product and eligible for currency, environment, status, capability, and configured priority. Gateway credentials are loaded by account infrastructure and never enter product request payloads or logs.

## Paymob status

Paymob is the first planned adapter. Its endpoints, authentication fields, signature method, webhook fields, and amount representation are deliberately unverified in this milestone. Implementation must use the official documentation for the selected Paymob integration version; until verified, a fake adapter is the only deterministic test provider.

## Contract testing

Every adapter must pass the shared fake-gateway contract suite covering checkout creation, timeout/unknown outcome handling, webhook verification, duplicate events, status inquiry, and supported/unsupported refunds. Paymob sandbox tests remain separate from unit/feature tests and require explicit credentials.
