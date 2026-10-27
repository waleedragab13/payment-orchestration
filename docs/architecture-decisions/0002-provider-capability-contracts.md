# ADR 0002: Model Gateway Capabilities as Separate Contracts

- Status: Accepted for Phase 1 design
- Date: 2026-10-27

## Context

Providers do not support identical operations or representations. A single gateway interface would force unsupported operations and spread provider conditionals through payment workflows.

## Decision

Define separate contracts for hosted checkout, webhook verification/parsing, status inquiry, refunds, and optional capture/cancellation. Resolve implementations through a registry and capability-aware account routing.

## Consequences

Adding a gateway is localized and unsupported features are explicit. Contract tests become mandatory. Provider documentation must be verified before an adapter is declared production-ready.
