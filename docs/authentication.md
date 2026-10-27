# Authentication Design

## Dashboard users

Dashboard users use Laravel session authentication with secure, HTTP-only cookies, CSRF protection, login throttling, password reset, email verification where required, password confirmation for sensitive actions, session invalidation, account activation/deactivation, and two-factor authentication.

Browser access tokens are not stored in localStorage. Authentication-sensitive events are audited without storing passwords, session secrets, or raw tokens.

The initial Super Admin is created through an explicit bootstrap operation that requires operator-provided credentials or a one-time deployment secret. No production credential is committed to the repository or seeders.

## Product backends

Product backends use OAuth2 Client Credentials through Laravel Passport over TLS. Each client is linked to one product and receives only narrow product API scopes. A product may have multiple clients for rotation or separate environments.

Client secrets are displayed only at issuance/rotation, stored in a non-reversible or provider-approved secure form, and revocable. Tokens are short-lived. Token claims are checked against the client’s database authorization; possession of a token never grants Super Admin access.

## API request requirements

- Bearer token required for product APIs.
- Product context derived from authenticated client.
- TLS required outside local development.
- `Idempotency-Key` required for payment creation and other retryable mutations.
- Request ID/correlation ID generated or propagated and included in safe logs.
- Rate limit applied per client and endpoint class.

## Unverified items

The current repository does not yet contain Passport, Fortify, 2FA, or API middleware configuration. These are implementation tasks for later milestones and must be tested before being called production-ready.
