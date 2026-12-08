<?php

return [
    'default_region' => env('PAYTABS_REGION', 'EGY'),
    'connect_timeout_seconds' => (int) env('PAYTABS_CONNECT_TIMEOUT_SECONDS', 5),
    'timeout_seconds' => (int) env('PAYTABS_TIMEOUT_SECONDS', 20),
    'webhook_url' => env('PAYTABS_WEBHOOK_URL'),
    'redirection_url' => env('PAYTABS_REDIRECTION_URL'),
    'regions' => [
        'SAU' => 'https://secure.paytabs.sa',
        'ARE' => 'https://secure.paytabs.com',
        'EGY' => 'https://secure-egypt.paytabs.com',
        'OMN' => 'https://secure-oman.paytabs.com',
        'JOR' => 'https://secure-jordan.paytabs.com',
        'IRQ' => 'https://secure-iraq.paytabs.com',
        'KWT' => 'https://secure-kuwait.paytabs.com',
        'MAR' => 'https://secure-morocco.paytabs.com',
        'QAT' => 'https://secure-doha.paytabs.com',
        'GLOBAL' => 'https://secure-global.paytabs.com',
    ],
    'cart_id_prefix' => env('PAYTABS_CART_ID_PREFIX', 'engaz_'),
    'cart_id_max_length' => 64,
];
