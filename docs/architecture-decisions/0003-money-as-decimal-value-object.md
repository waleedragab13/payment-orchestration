# ADR 0003: Represent Money as Exact Decimal Data

- Status: Accepted for Phase 1 design
- Date: 2026-10-27

## Context

Payment amounts must not lose precision through binary floating point, and providers use different amount/exponent formats. Storage is constrained to `DECIMAL(19,4)`.

## Decision

Use a Money value object containing an exact decimal string and ISO 4217 currency code. Use exact arithmetic, explicit scale validation, currency matching, and explicit rounding policies. Reject unsupported precision rather than silently rounding.

## Consequences

All payment code must avoid float casts. Gateway adapters perform provider-specific formatting. Currency and amount behavior requires focused unit tests and clear error responses.
