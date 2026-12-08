# Authentication Design

## Dashboard users

Dashboard users use Laravel session authentication with secure, HTTP-only cookies, CSRF protection, login throttling, password reset, email verification where required, password confirmation for sensitive actions, session invalidation, account activation/deactivation, and two-factor authentication.

Browser access tokens are not stored in localStorage. Authentication-sensitive events are audited without storing passwords, session secrets, or raw tokens.

The initial Super Admin is created through `php artisan identity:bootstrap-super-admin`. The command reads and confirms an operator-provided password interactively, requires at least 12 characters, marks the user active and verified, and never commits a credential to the repository or seeders.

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

## Sprint 02 implementation

Fortify `v1.41.0` is installed and provides login/logout, reset-password, email verification, password confirmation, profile/password updates, and two-factor routes. Public registration is disabled. Authentication uses the `web` session guard, CSRF protection, secure session configuration, and a five-attempt-per-minute email/IP limiter. The authentication callback rejects inactive users before a session is created.

Human Super Admin bypasses are limited to the `web` guard and never apply to machine/API clients.

## Product API OAuth2

Passport `v13.10.0` owns the official OAuth tables and keys. Product backends use only the Client Credentials grant at `POST /oauth/token`; no refresh token is issued for these clients. Access tokens default to ten minutes and are accepted only over HTTPS in production.

The supported scope is `integration:context`. The product admin creates a client at `/admin/products/{product}/api-clients`; the plain secret is rendered once, then only Passport's hashed secret remains. Rotation revokes existing access tokens and displays a new secret once. Revoke/disable also revoke existing tokens. List/detail/admin responses never include a secret.

The client UUID is mapped to one Product in `product_api_clients`. Passport scope finalization and resource middleware both require the requested scope to be in that mapping. The API product context is never taken from a request body or header, and machine requests do not consult Spatie dashboard roles.
