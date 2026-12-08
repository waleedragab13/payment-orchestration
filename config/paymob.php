<?php

return [
    'regional_base_url' => env('PAYMOB_REGIONAL_BASE_URL', 'https://accept.paymob.com'),
    'unified_checkout_url' => env('PAYMOB_UNIFIED_CHECKOUT_URL', 'https://accept.paymob.com/unifiedcheckout/'),
    'connect_timeout_seconds' => (int) env('PAYMOB_CONNECT_TIMEOUT_SECONDS', 5),
    'timeout_seconds' => (int) env('PAYMOB_TIMEOUT_SECONDS', 20),
    'expiration_seconds' => (int) env('PAYMOB_INTENTION_EXPIRATION_SECONDS', 3600),
    'webhook_url' => env('PAYMOB_WEBHOOK_URL'),
    'redirection_url' => env('PAYMOB_REDIRECTION_URL'),
];
