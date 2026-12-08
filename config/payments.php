<?php

return [
    'intent_ttl_minutes' => (int) env('PAYMENT_INTENT_TTL_MINUTES', 30),
    'idempotency_ttl_minutes' => (int) env('PAYMENT_IDEMPOTENCY_TTL_MINUTES', 24 * 60),
    'idempotency_lease_seconds' => (int) env('PAYMENT_IDEMPOTENCY_LEASE_SECONDS', 120),
    'gateway_environment' => env('PAYMENT_GATEWAY_ENVIRONMENT', env('APP_ENV') === 'production' ? 'production' : 'sandbox'),
    'gateway_previous_credentials_grace_hours' => (int) env('PAYMENT_GATEWAY_PREVIOUS_CREDENTIALS_GRACE_HOURS', 24),
];
