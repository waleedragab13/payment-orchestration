# Sprint 08 testing audit

This audit records the repository state at the start of Sprint 07. “Existing”
means present in the codebase; it does not mean the scenario has passed in an
isolated MySQL run.

| Component | Existing implementation | Test coverage | Missing scenarios | Security risk | Priority | Proposed test type | Verification status |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Money value object | Exact decimal strings, BCMath, ISO currency/minor units | Unit tests for normalization, arithmetic, mismatch, bounds | More malformed input and serialization cases | Float/rounding corruption | P0 | Unit/property tests | Implemented and unit-tested |
| Payment state machine | Explicit `created`, `processing`, terminal states | Unit tests cover invalid transition, evidence, active-attempt cancellation | Every valid edge and terminal-state rejection | Fabricated success or regression | P0 | Unit tests | Partial; expand in Sprint 07 |
| Payment intent creation | Product-scoped intent, source subdomain, idempotency, outbox transaction | Feature tests exist | MySQL atomic rollback and concurrent keys | Duplicate financial intent | P0 | MySQL integration/concurrency | Implemented; isolated suite passed |
| Hosted checkout | Gateway registry, attempt, checkout idempotency, unknown outcome | Paymob/PayTabs adapter tests | DB rollback, duplicate checkout, timeout recovery | Duplicate provider action | P0 | MySQL integration/contract | Partial |
| Payment finalization | Verified webhook processor and status history | Verifier and reliability tests | Full transaction/outbox rollback and terminal replay | Unauthorized success | P0 | Integration/security/concurrency | Partial |
| Paymob adapter | Hosted checkout, inquiry, HMAC mapping | HTTP fake tests | Malformed responses and merchant/amount/currency mismatch matrix | Provider spoofing | P0 | Contract tests | Partial |
| PayTabs adapter | Regional endpoint, checkout, callback/return verification, inquiry | HTTP fake tests | Full malformed/error/mismatch matrix | Signature confusion or wrong merchant | P0 | Contract tests | Partial |
| Product isolation | OAuth client maps to one product; source subdomain is product-system data | Existing OAuth/access tests | Cross-product intent/transaction/account matrix | Data disclosure | P0 | API/security tests | Isolated suite passed |
| Passport Client Credentials | Token middleware and scopes | Existing OAuth tests | Additional foreign-client matrix | Unauthorized API access | P0 | API tests | Isolated suite passed |
| Outbox/notifications | Transactional outbox, retries, dead letters, SSRF validation | Reliability and URL-validator tests | Retry exhaustion and duplicate workers | Data loss/SSRF | P0 | MySQL integration/failure injection | Partial |
| Reconciliation/recovery | Inquiry, mismatch classification, recovery workflows | Sprint 06 tests | Locking, stale results, provider-only matrix | Incorrect financial conclusion | P0 | MySQL integration | Partial |
| Admin authorization | Global gateway policy plus product context/Spatie permissions | Access-management and gateway-account feature tests | Additional role matrix and browser secret exposure | Privilege escalation | P1 | Feature/security tests | Isolated suite passed |
| Integration playground | Developer-only HTTP client UI | HTTP client feature coverage | Browser smoke and production-disabled behavior | Secret/token leakage | P1 | Feature/browser smoke | Partial |
| Concurrency | Locking primitives exist | `docker/test/concurrency.sh` added; no run yet | 20-way idempotency/webhook/worker races | Duplicate charge/event | P0 | Multi-process MySQL harness | Implemented as opt-in harness; not executed |
| Sandbox E2E | Paymob/PayTabs adapters configurable | No default external calls | Real checkout/callback/CRM delivery | Test credentials/live side effects | P1 | Opt-in E2E | Blocked until dedicated credentials/callback |
| CI quality gates | `Jenkinsfile` added with isolated MySQL and frontend stages | Pipeline not executed in this workspace | Reports, coverage, static analysis publication and credentials binding | Regressions reach deploy | P0 | Jenkins pipeline | Implemented; CI execution pending |

The former PHPUnit SQLite default is not an acceptable substitute for this
project’s MySQL-specific migrations, decimal behavior, row locks, or unique
constraints. The isolated Docker environment is the required path for database
tests.

## Closure audit — 2026-11-03

The reported legacy failures were audited against the current working tree:

| Reported failure class | Reproduction result | Classification | Root-cause conclusion |
| --- | --- | --- | --- |
| Login/web CSRF `419` cases | Not reproduced; current authentication tests pass in both default and isolated runs | Obsolete historical expectation or prior test setup | Current session configuration and CSRF middleware are intact; no global exemption was added. |
| Passport token endpoint `500` cases | Not reproduced; all 9 OAuth tests pass through the real Client Credentials endpoint | Obsolete historical expectation or prior test setup | Official Passport migrations, isolated keys, client setup, scopes, and token middleware are functioning. No OAuth bypass was added. |
| MySQL `SQLSTATE[HY000] [2002] Connection refused` during an early run | Reproduced only before the MySQL service became healthy | Environment defect | Compose readiness sequencing, not application code; the rerun after health checks passed. |
| 50 Pint style findings | Reproduced and mechanically fixed | Quality-gate defect | Formatting only; Pint now passes all 298 files. |

Current closure evidence is `66 passed / 185 assertions` on MySQL and `51
passed / 164 assertions` on the default PHPUnit path. No provider sandbox call,
live transaction, or production/staging database operation was performed.
