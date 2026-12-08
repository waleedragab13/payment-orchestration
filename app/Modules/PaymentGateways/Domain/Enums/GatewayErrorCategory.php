<?php

namespace App\Modules\PaymentGateways\Domain\Enums;

enum GatewayErrorCategory: string
{
    case AuthenticationFailure = 'authentication_failure';
    case InvalidConfiguration = 'invalid_configuration';
    case UnsupportedCurrency = 'unsupported_currency';
    case UnsupportedCapability = 'unsupported_capability';
    case ProviderValidation = 'provider_validation_error';
    case ProviderTimeout = 'provider_timeout';
    case ProviderUnavailable = 'provider_unavailable';
    case InvalidWebhookSignature = 'invalid_webhook_signature';
    case UnknownTransaction = 'unknown_transaction_result';
}
