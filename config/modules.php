<?php

return [
    // Ownership/reference map only. Laravel executes the collected copies
    // from database/migrations and does not load these paths directly.
    'owned_migrations' => [
        app_path('Modules/Identity/Infrastructure/Database/Migrations'),
        app_path('Modules/Products/Infrastructure/Database/Migrations'),
        app_path('Modules/Currencies/Infrastructure/Database/Migrations'),
        app_path('Modules/AccessControl/Infrastructure/Database/Migrations'),
        app_path('Modules/PaymentGateways/Infrastructure/Database/Migrations'),
        app_path('Modules/Integrations/Infrastructure/Database/Migrations'),
        app_path('Modules/Payments/Infrastructure/Database/Migrations'),
        app_path('Modules/Notifications/Infrastructure/Database/Migrations'),
        app_path('Modules/Audit/Infrastructure/Database/Migrations'),
    ],
];
