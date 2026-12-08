# ADR 0003: Represent Money as Signed Minor Units (Superseded)

> Superseded by [`docs/adr/002-money-decimal.md`](../adr/002-money-decimal.md) on 2026-10-28.

- Status: Accepted
- Date: 2026-10-27

This historical decision required signed `BIGINT` minor units. It no longer describes the current schema; persisted amounts now use `DECIMAL(19,4)` and the accepted implementation is documented in ADR 002.

The historical implementation was replaced through an additive migration after confirming that the financial tables had no rows.
