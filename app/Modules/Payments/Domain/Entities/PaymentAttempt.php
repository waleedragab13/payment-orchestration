<?php

namespace App\Modules\Payments\Domain\Entities;

use App\Modules\Payments\Domain\Enums\PaymentAttemptStatus;
use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use DomainException;

final class PaymentAttempt
{
    public function __construct(
        public readonly string $publicId,
        public readonly int $productId,
        public readonly int $paymentIntentId,
        public readonly int $paymentGatewayAccountId,
        public readonly int $attemptNumber,
        public readonly Money $money,
        private PaymentAttemptStatus $status = PaymentAttemptStatus::Initiated,
    ) {
        if ($this->attemptNumber < 1) {
            throw new DomainException('Payment attempt number must be positive.');
        }

        if (! $this->money->isPositive()) {
            throw new DomainException('Payment attempt amount must be greater than zero.');
        }
    }

    public function status(): PaymentAttemptStatus
    {
        return $this->status;
    }

    public function transitionTo(PaymentAttemptStatus $target): void
    {
        if ($this->status->isActive() && $target === PaymentAttemptStatus::Succeeded) {
            $this->status = $target;

            return;
        }

        if ($this->status === $target || ! $this->status->isActive()) {
            throw new DomainException('Payment attempt is already finalized.');
        }

        if (! in_array($target, [PaymentAttemptStatus::Pending, PaymentAttemptStatus::Processing, PaymentAttemptStatus::Failed, PaymentAttemptStatus::Cancelled, PaymentAttemptStatus::Expired, PaymentAttemptStatus::Unknown], true)) {
            throw new DomainException('Invalid payment attempt transition.');
        }

        $this->status = $target;
    }
}
