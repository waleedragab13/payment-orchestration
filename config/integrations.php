<?php

return [
    'rate_limit_per_minute' => (int) env('INTEGRATION_RATE_LIMIT_PER_MINUTE', 60),
    'oauth_token_rate_limit_per_minute' => (int) env('OAUTH_TOKEN_RATE_LIMIT_PER_MINUTE', 10),
    'playground' => [
        'enabled' => (bool) env('INTEGRATION_PLAYGROUND_ENABLED', false),
        'base_url' => rtrim((string) env('INTEGRATION_PLAYGROUND_BASE_URL', env('APP_URL', 'http://localhost')), '/'),
        'connect_timeout_seconds' => (int) env('INTEGRATION_PLAYGROUND_CONNECT_TIMEOUT_SECONDS', 3),
        'timeout_seconds' => (int) env('INTEGRATION_PLAYGROUND_TIMEOUT_SECONDS', 10),
    ],
];
