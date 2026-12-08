<?php

namespace App\Modules\PaymentGateways\Domain\Services;

use App\Modules\PaymentGateways\Domain\Contracts\CheckoutGatewayInterface;
use App\Modules\PaymentGateways\Domain\Contracts\GatewayDiagnosticsInterface;
use App\Modules\PaymentGateways\Domain\Contracts\PaymentStatusInquiryInterface;
use App\Modules\PaymentGateways\Domain\Contracts\WebhookPayloadMapperInterface;
use App\Modules\PaymentGateways\Domain\Contracts\WebhookVerificationInterface;
use InvalidArgumentException;

final readonly class GatewayManifest
{
    /**
     * @param  array<string, mixed>  $credentialSchema
     * @param  array<string, mixed>  $configurationSchema
     * @param  list<string>  $environments
     * @param  list<string>  $supportedCurrencies
     * @param  list<string>  $supportedRegions
     */
    public function __construct(
        public string $code,
        public string $displayName,
        public CheckoutGatewayInterface $checkout,
        public GatewayCapabilities $capabilities,
        public array $credentialSchema,
        public array $configurationSchema,
        public array $environments = ['sandbox', 'production'],
        public array $supportedCurrencies = [],
        public array $supportedRegions = [],
        public ?PaymentStatusInquiryInterface $inquiry = null,
        public ?WebhookVerificationInterface $webhookVerifier = null,
        public ?WebhookPayloadMapperInterface $webhookMapper = null,
        public ?GatewayDiagnosticsInterface $diagnostics = null,
        public ?string $webhookRouteName = null,
        public ?string $returnRouteName = null,
    ) {
        if (! preg_match('/^[a-z][a-z0-9-]{1,63}$/', $code)) {
            throw new InvalidArgumentException('Gateway code must be a stable lowercase slug.');
        }
        if ($displayName === '' || $environments === []) {
            throw new InvalidArgumentException('Gateway manifest metadata is incomplete.');
        }
    }

    /** @return array<string, mixed> */
    public function toPublicArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->displayName,
            'capabilities' => $this->capabilities->values,
            'credential_schema' => $this->credentialSchema,
            'configuration_schema' => $this->configurationSchema,
            'environments' => $this->environments,
            'supported_currencies' => $this->supportedCurrencies,
            'supported_regions' => $this->supportedRegions,
            'webhook' => $this->webhookVerifier !== null,
            'inquiry' => $this->inquiry !== null,
            'diagnostics' => $this->diagnostics !== null,
        ];
    }
}
