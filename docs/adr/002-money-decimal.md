# ADR 002: Persist Money as DECIMAL(19,4) Decimal Strings

- Status: Accepted
- Date: 2026-10-28
- Supersedes: [ADR 001](001-money.md)

Persist payment amounts in MySQL as `DECIMAL(19,4)`. Application boundaries accept and return exact decimal strings; PHP floats are forbidden. Currency remains ISO 4217 `CHAR(3)`, and `currencies.minor_units` (0–4) controls accepted fractional precision.

The immutable `Money` value object uses BCMath for addition, subtraction, comparison, equality, and exact conversion to provider minor units. It rejects invalid precision, exponent notation, values outside the `DECIMAL(19,4)` range, and currency mismatch. Payment creation independently requires a positive amount; domain calculations may use zero or negative values.

Future gateway adapters own conversion to provider-specific formats. No Paymob or provider adapter is implemented by this decision.
