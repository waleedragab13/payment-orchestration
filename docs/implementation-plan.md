# Implementation Plan and Milestone Gate

## Milestones

1. **Assessment and architecture** — repository baseline, requirements, boundaries, threat model, dependency plan, and documentation. **Current milestone.**
2. **Database foundation** — migrations, constraints, seed/reference data, data dictionary, ERD, and schema tests.
3. **Human authentication** — session auth, password reset, verification, 2FA, throttling, account controls, and audit events.
4. **RBAC and isolation** — product context, policies, role/permission management, and cross-product security tests.
5. **Products and companies** — product lifecycle, company registration, idempotent API, and archival rules.
6. **OAuth2 clients** — Passport client credentials, scopes, rotation/revocation, rate limits, and audit coverage.
7. **Currencies and gateways** — Money value object, currency policy, gateway catalog/accounts, registry, routing, and fakes.
8. **Payments and hosted checkout** — idempotent payment creation, attempts, state machines, and checkout response.
9. **Paymob webhooks** — only after official integration details are verified; secure receipt, parsing, transitions, and inquiry.
10. **Notifications, refunds, reconciliation, and audit** — outbox, delivery retries, refund locking, inquiry jobs, and operational views.
11. **Dashboard, hardening, and release** — Vue/Inertia screens, full test matrix, security review, deployment, and runbooks.

## Gate for each milestone

Before moving forward, record architectural decisions, changed invariants, files created/modified, commands actually executed, test names and actual results, migration/deployment impact, outstanding assumptions and risks, and documentation updates/operator procedures. Every feature must also pass the [Mandatory Architecture Rules](architecture-rules.md), including layer ownership, dependency direction, transaction boundaries, and test strategy.

Milestone 2 must not start until the architecture and requirements in this repository are approved. This is especially important because it introduces irreversible schema and dependency decisions.

## Current risks and assumptions

- The execution environment lacks PHP and Composer, so runtime compatibility is not verified here.
- The project does not yet have MySQL/Redis/Docker orchestration committed.
- The target package set is not installed; versions must be selected against the current Laravel 12 lock file.
- Paymob documentation/version and sandbox credentials are not available in the repository; no provider-specific fact is assumed.
- The empty `.git` directory means the local snapshot does not provide a usable change history baseline.

## Open questions requiring product/operations input

- Which Paymob integration/version and environment are approved for Phase 1?
- What are the per-product and per-client transaction amount/rate limits?
- Which callback URLs, notification retention period, audit retention period, and payment retention period are required?
- Is email verification mandatory for every dashboard user, and which 2FA method is approved?
- What are the deployment/secret-management standards for production?
- Which currencies and gateway environments must be enabled at launch?
