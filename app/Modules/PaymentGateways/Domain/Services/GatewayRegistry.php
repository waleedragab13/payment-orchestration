<?php

namespace App\Modules\PaymentGateways\Domain\Services;

use App\Modules\PaymentGateways\Domain\Contracts\CheckoutGatewayInterface;
use App\Modules\PaymentGateways\Domain\Contracts\PaymentStatusInquiryInterface;
use App\Modules\PaymentGateways\Domain\Contracts\WebhookPayloadMapperInterface;
use App\Modules\PaymentGateways\Domain\Contracts\WebhookVerificationInterface;
use InvalidArgumentException;

final class GatewayRegistry
{
    /** @var array<string, GatewayManifest> */
    private array $manifests = [];

    public function register(GatewayManifest $manifest): void
    {
        if (isset($this->manifests[$manifest->code])) {
            throw new InvalidArgumentException("Gateway code is already registered: [{$manifest->code}].");
        }

        $this->manifests[$manifest->code] = $manifest;
    }

    public function manifest(string $code): GatewayManifest
    {
        return $this->manifests[$code] ?? throw new InvalidArgumentException("Gateway [{$code}] is not registered.");
    }

    /** @return list<GatewayManifest> */
    public function manifests(): array
    {
        return array_values($this->manifests);
    }

    /** @return list<array<string, mixed>> */
    public function publicManifests(): array
    {
        return array_map(static fn (GatewayManifest $manifest): array => $manifest->toPublicArray(), $this->manifests());
    }

    public function has(string $code): bool
    {
        return isset($this->manifests[$code]);
    }

    public function hostedCheckout(string $code): CheckoutGatewayInterface
    {
        return $this->manifest($code)->checkout;
    }

    /** @return list<string> */
    public function hostedCheckoutCodes(): array
    {
        return array_keys($this->manifests);
    }

    public function statusInquiry(string $code): PaymentStatusInquiryInterface
    {
        return $this->manifest($code)->inquiry
            ?? throw new InvalidArgumentException("Gateway [{$code}] does not support transaction inquiry.");
    }

    public function statusInquiryOrNull(string $code): ?PaymentStatusInquiryInterface
    {
        return $this->manifest($code)->inquiry;
    }

    public function webhookVerifier(string $code): WebhookVerificationInterface
    {
        return $this->manifest($code)->webhookVerifier
            ?? throw new InvalidArgumentException("Gateway [{$code}] does not register webhook verification.");
    }

    public function webhookPayloadMapper(string $code): WebhookPayloadMapperInterface
    {
        return $this->manifest($code)->webhookMapper
            ?? throw new InvalidArgumentException("Gateway [{$code}] does not register webhook mapping.");
    }

    public function webhookRouteName(string $code): ?string
    {
        return $this->manifest($code)->webhookRouteName;
    }

    public function returnRouteName(string $code): ?string
    {
        return $this->manifest($code)->returnRouteName;
    }
}
