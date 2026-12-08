# ADR 001: Persist Money as Signed BIGINT Minor Units (Superseded)

- Status: Superseded by [ADR 002](002-money-decimal.md)
- Date: 2026-10-27

This was the original Sprint 04 decision. It is retained as historical context only; current persisted payment amounts use `DECIMAL(19,4)` as documented in ADR 002.

The old implementation has been replaced without editing applied migrations. No financial history existed at replacement time, so no conversion pipeline was required.
