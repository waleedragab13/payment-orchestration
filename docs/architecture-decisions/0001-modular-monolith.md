# ADR 0001: Use a Modular Monolith

- Status: Accepted for Phase 1 design
- Date: 2026-10-27

## Context

The platform serves several independent products but needs consistent authorization, payment state, audit, idempotency, and financial transaction boundaries. Phase 1 does not require independently scaling or deploying separate services.

## Decision

Use one Laravel application with explicit modules and one primary MySQL database. Keep gateway adapters, queues, and provider integration code behind contracts inside the monolith.

## Consequences

Transactions and authorization are simpler to reason about, while module discipline is required to prevent cross-boundary coupling. Future extraction is possible only if contracts and ownership remain explicit; extraction is not a Phase 1 goal.
