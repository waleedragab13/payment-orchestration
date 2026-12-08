<?php

use App\Modules\AccessControl\Providers\AccessControlServiceProvider;
use App\Modules\Audit\Providers\AuditServiceProvider;
use App\Modules\Identity\Providers\IdentityServiceProvider;
use App\Modules\Integrations\Providers\IntegrationsServiceProvider;
use App\Modules\PaymentGateways\Providers\PaymentGatewayServiceProvider;
use App\Modules\Payments\Providers\PaymentsServiceProvider;
use App\Modules\SharedKernel\Providers\DatabaseServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    IdentityServiceProvider::class,
    IntegrationsServiceProvider::class,
    PaymentsServiceProvider::class,
    PaymentGatewayServiceProvider::class,
    AccessControlServiceProvider::class,
    AuditServiceProvider::class,
    DatabaseServiceProvider::class,
];
