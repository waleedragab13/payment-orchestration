<?php

namespace App\Modules\Payments\Domain\Entities;

use App\Modules\Payments\Domain\Enums\PaymentIntentStatus;
use App\Modules\Payments\Domain\Exceptions\InvalidPaymentTransition;
use App\Modules\Payments\Domain\Exceptions\UnsafePaymentCancellation;
use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use DateTimeImmutable;
use DomainException;

final class PaymentIntent
{
    public function __construct(
        public readonly string $publicId,
        public readonly int $productId,
        public readonly ?string $sourceSubdomain,
        public readonly string $externalReference,
        public readonly Money $money,
        public readonly string $description,
        public readonly array $metadata,
        public readonly ?DateTimeImmutable $expiresAt,
        private PaymentIntentStatus $status = PaymentIntentStatus::Created,
    ) {
        if (! $money->isPositive()) {
            throw new DomainException('Payment intent amount must be greater than zero.');
        }
    }

    public function status(): PaymentIntentStatus
    {
        return $this->status;
    }

    public function transitionTo(
        PaymentIntentStatus $target,
        bool $trustedProviderEvidence = false,
        bool $hasActiveProviderAttempt = false,
    ): void {
        if ($target === PaymentIntentStatus::Cancelled || $target === PaymentIntentStatus::Expired) {
            if ($hasActiveProviderAttempt) {
                throw new UnsafePaymentCancellation;
            }
        }

        $allowed = match ($this->status) {
            PaymentIntentStatus::Created => [
                PaymentIntentStatus::Processing,
                PaymentIntentStatus::Cancelled,
                PaymentIntentStatus::Expired,
                PaymentIntentStatus::Failed,
            ],
            PaymentIntentStatus::Processing => [
                PaymentIntentStatus::Succeeded,
                PaymentIntentStatus::Failed,
                PaymentIntentStatus::Cancelled,
                PaymentIntentStatus::Expired,
            ],
            default => [],
        };

        if (! in_array($target, $allowed, true)) {
            throw new InvalidPaymentTransition($this->status->value, $target->value);
        }

        if (in_array($target, [PaymentIntentStatus::Succeeded, PaymentIntentStatus::Failed], true)
            && ! $trustedProviderEvidence) {
            throw new DomainException('A provider-backed payment status requires trusted provider evidence.');
        }

        $this->status = $target;
    }
}
