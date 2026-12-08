<?php

namespace Tests\Unit;

use App\Modules\Payments\Domain\Entities\PaymentIntent;
use App\Modules\Payments\Domain\Enums\PaymentIntentStatus;
use App\Modules\Payments\Domain\Exceptions\InvalidPaymentTransition;
use App\Modules\Payments\Domain\Exceptions\UnsafePaymentCancellation;
use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use PHPUnit\Framework\TestCase;

final class PaymentIntentDomainTest extends TestCase
{
    public function test_payment_intent_rejects_invalid_transition(): void
    {
        $intent = new PaymentIntent('01H00000000000000000000000', 1, null, 'order-1', new Money('100.00', 'EGP', 2), '', [], null);
        $intent->transitionTo(PaymentIntentStatus::Processing);

        $this->expectException(InvalidPaymentTransition::class);
        $intent->transitionTo(PaymentIntentStatus::Created);
    }

    public function test_success_requires_provider_evidence(): void
    {
        $intent = new PaymentIntent('01H00000000000000000000001', 1, null, 'order-2', new Money('100.00', 'EGP', 2), '', [], null);
        $intent->transitionTo(PaymentIntentStatus::Processing);

        $this->expectException(\DomainException::class);
        $intent->transitionTo(PaymentIntentStatus::Succeeded);
    }

    public function test_processing_intent_with_active_attempt_cannot_be_cancelled(): void
    {
        $intent = new PaymentIntent('01H00000000000000000000002', 1, null, 'order-3', new Money('100.00', 'EGP', 2), '', [], null);
        $intent->transitionTo(PaymentIntentStatus::Processing);

        $this->expectException(UnsafePaymentCancellation::class);
        $intent->transitionTo(PaymentIntentStatus::Cancelled, false, true);
    }
}
