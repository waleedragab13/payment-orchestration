# Security testing

The minimum negative-security matrix covers:

- missing, expired, revoked, invalid, and under-scoped OAuth tokens;
- cross-product intent, transaction, merchant-account, and company access;
- product-admin access to encrypted gateway credentials;
- missing, invalid, tampered, replayed, wrong-merchant, wrong-amount, and
  wrong-currency provider callbacks;
- HTTPS-only outbound URLs, private/reserved IP rejection, redirects,
  signed notifications, and retry exhaustion;
- safe error responses with no bearer token, server key, cardholder data, or
  raw provider payload in logs/responses.

Tests exercise backend middleware, policies, and use cases. UI visibility is
not an authorization control. Fixtures and HTTP fakes are local only.
