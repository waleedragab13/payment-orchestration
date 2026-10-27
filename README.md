# Central Payment Gateway Platform

Centralized payment orchestration for independent products such as CRM, Navi, HRM, and Books. The target is one Laravel modular monolith backed by one primary MySQL database; it is not a collection of microservices.

## Current status

Milestone 1 (assessment and architecture) is documented. No production payment code, schema migration, gateway integration, or dependency upgrade has been started yet. The next milestone requires explicit approval because it changes the database and dependency graph.

The current checkout is a Laravel 12 skeleton. Its committed lock file resolves Laravel `v12.70.1`, while `composer.json` currently allows PHP `^8.2`. The target requirements call for PHP 8.3+, MySQL 8, Redis, Horizon, Fortify, Passport, Spatie Permission, Vue 3, TypeScript, and Inertia; these are not installed in the current project snapshot.

## Documentation map

- [Architecture](docs/architecture.md) — module boundaries, dependency direction, and request flow.
- [Mandatory architecture rules](docs/architecture-rules.md) — strict layer responsibilities and implementation gates.
- [Business requirements](docs/business-requirements.md) — Phase 1 scope, exclusions, invariants, and trust boundaries.
- [Domain model](docs/domain-model.md) — aggregate and entity inventory for the schema milestone.
- [Authentication](docs/authentication.md) — dashboard and machine-to-machine authentication design.
- [Authorization](docs/authorization.md) — product isolation, roles, permissions, and context rules.
- [Gateway adapter guide](docs/gateway-adapter-guide.md) — capability-based integration contracts.
- [Webhook security](docs/webhook-security.md) — inbound and outbound webhook security baseline.
- [Threat model](docs/threat-model.md) — threats, controls, and residual risks.
- [Implementation plan](docs/implementation-plan.md) — milestones, gates, risks, and verification requirements.
- [Architecture decisions](docs/architecture-decisions/) — decisions that should remain discoverable for future maintainers.

Planned during later milestones: database schema/data dictionary, ERD, API reference, payment lifecycle runbook, Paymob integration notes, reconciliation runbook, deployment guide, and testing guide. They will be updated only when the corresponding behavior is implemented and verified.

## Current repository assessment

- PHP and Composer are not available in the current execution environment, so tests and migrations could not be executed during Milestone 1.
- The default environment is SQLite with database-backed queue/cache/session settings; this is not the production target.
- The repository contains only the default `User` model, starter migrations, a welcome route, and example tests.
- The repository snapshot contains an empty `.git` directory, so Git status/history cannot be used as a reliable change baseline here.

## Development prerequisites

Before Milestone 2, provide PHP 8.3+, Composer 2, MySQL 8, Redis, Node.js/npm, and the project’s approved local orchestration method. Dependency installation must be reviewed against the locked Laravel version; packages must not be upgraded blindly.

## Security baseline

Never commit production credentials, gateway secrets, OAuth client secrets, access tokens, card data, or unredacted provider payloads. Payment confirmation comes only from verified provider events or an authoritative provider inquiry, never from a customer redirect.

## License

The application is based on Laravel and remains subject to the project’s chosen application license. Add the final project license before the first production release.
