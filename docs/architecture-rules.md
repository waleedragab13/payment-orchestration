# Mandatory Architecture Rules

These rules apply to every module and feature in the Engaz Payment Platform. They are implementation gates, not optional style guidance.

## Layer responsibilities

```text
Presentation -> Application -> Domain
Infrastructure -> Domain/Application contracts
```

### Presentation

Controllers receive validated input, obtain authenticated context, call one application use case, and transform the result into an HTTP response. Form Requests perform input validation and preliminary authorization. API Resources transform output only.

Controllers, Form Requests, Resources, routes, jobs, listeners, providers, Blade, and Vue components must not contain payment calculations, database queries that implement business rules, provider calls, or domain decisions.

### Application

Application use cases coordinate workflows, permissions, repository calls, domain services, local transaction boundaries, gateway contracts, persistence, and outbox/event dispatch. They must not contain provider-specific HTTP or raw SQL.

Use focused use cases such as `CreatePaymentUseCase`, `InitiateCheckoutUseCase`, `ProcessGatewayWebhookUseCase`, `RefundPaymentUseCase`, and `ReconcilePaymentUseCase`. Do not create a generic God service such as `PaymentService`.

### Domain

The domain is framework-independent wherever practical. It contains entities, immutable value objects, domain services, events, business rules, state transitions, exceptions, and contracts. It must not import Laravel HTTP, Eloquent, Redis, Paymob SDKs, or infrastructure implementations.

Keep entity-specific invariants on the entity. Use a domain service only when the rule does not naturally belong to one entity or value object.

### Infrastructure

Infrastructure implements Eloquent repositories, provider adapters, Redis, encryption, OAuth2, webhook transport, external HTTP clients, and audit persistence. Provider integrations are always behind narrow contracts.

### Jobs, listeners, and providers

Jobs and listeners are thin delegates to application use cases or focused services. Service Providers only bind dependencies, load configuration, and register modules; they never execute business workflows.

## Repository policy

Use repository contracts only at meaningful domain boundaries. Contracts express domain operations rather than mirroring every Eloquent method. Do not expose Eloquent models to the domain layer. Use dedicated query services for complex reporting and dashboard filters; avoid repositories for trivial reads.

## Payment integration policy

Payment orchestration depends on capability contracts for hosted checkout, webhook verification/parsing, status inquiry, and refunds. Paymob-specific behavior belongs in Infrastructure. A new gateway must be addable without changing core payment-domain logic.

## Transaction boundaries

Never hold a database transaction open while waiting for a remote gateway. Persist durable state before/after external calls, classify unknown outcomes for reconciliation, and use local transactions for atomic changes. External notifications use the transactional outbox pattern. Concurrent refund and state operations must protect financial invariants with database locking/constraints.

## Money policy

Persist money as `DECIMAL(19,4)` decimal strings with ISO `CHAR(3)` currency codes. Never use PHP floating-point arithmetic. Use an immutable Money value object containing an exact decimal amount, currency code, and minor-unit metadata. Validate precision against the currency and keep gateway-specific minor-unit formatting in adapters.

## Required design record before each module

Before implementing a module, document:

1. Responsibilities and explicit exclusions.
2. Entities and value objects.
3. Application use cases.
4. Domain services and invariants.
5. Infrastructure contracts and implementations.
6. Dependency direction.
7. Transaction boundaries.
8. Unit, integration, contract, feature, and security test strategy.

## Implementation deliverables

Each implemented feature must include the applicable Controller, Form Request, DTO/Command, application use case, domain entity/value object, domain service, repository contract/implementation, infrastructure adapter, dependency-injection binding, unit tests, and feature/integration tests. Not every feature needs every artifact; the choice must be justified and unnecessary abstractions must be avoided.

The implementation notes must explain the SOLID principles and design patterns actually used. No feature proceeds to the next milestone without approval.
