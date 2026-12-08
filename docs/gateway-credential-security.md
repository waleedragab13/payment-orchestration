# Gateway credential security

Gateway credentials are serialized and encrypted with Laravel's application encryption before persistence in `payment_gateway_accounts.credentials_encrypted`. The encrypted value is hidden by the Eloquent model and is never included in Inertia DTOs, audit metadata, logs, or diagnostic output.

Secret fields are identified by the plugin manifest. Create accepts them once; the response only confirms creation. Updates reject non-empty secret fields and require the explicit rotate action. Rotation stores the prior credential set encrypted with `previous_credentials_expires_at`; the default grace period is 24 hours and is configurable through `PAYMENT_GATEWAY_PREVIOUS_CREDENTIALS_GRACE_HOURS`. After expiry, the old set is ignored.

Paymob HMAC and PayTabs callback verification try the current credential and, only while the grace timestamp is in the future, the previous credential. Browser returns never finalize payments. Diagnostics validate local presence, schema, HTTPS, and provider-region metadata; they do not make charge-like or unbounded provider calls and report provider credential validation as unsupported when no safe endpoint exists.

Private keys, bearer tokens, raw provider payloads, and secret values remain excluded from logs and generated artifacts. Production secrets must be supplied through deployment secret management, not committed configuration.
