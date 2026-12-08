# CI quality gates

The intended Jenkins order is checkout/dependency validation, Composer and
Pint, isolated MySQL integration tests, API/security/gateway contracts,
opt-in concurrency tests, frontend build validation, report publication, and
one explicit quality-gate decision.

Provider sandbox tests belong in a separate manually approved or scheduled
job. Secrets come from Jenkins Credentials and are never echoed. A failed
required test fails the pipeline.

Coverage policy is baseline-based until a measured baseline is committed:

- critical pure domain logic: target at least 90%;
- critical application workflows: target at least 85%;
- overall project: establish and improve the measured baseline.

Coverage does not replace isolation, security, or concurrency evidence.
