<?php

namespace Tests\Sprint07;

use App\Modules\Payments\Domain\Entities\PaymentIntent;
use App\Modules\Payments\Domain\Enums\PaymentIntentStatus;
use App\Modules\Payments\Domain\Exceptions\InvalidPaymentTransition;
use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use DomainException;
use PHPUnit\Framework\TestCase;

final class PaymentIntentStateMatrixTest extends TestCase
{
    public function test_created_can_start_processing(): void
    {
        $intent = $this->intent();
        $intent->transitionTo(PaymentIntentStatus::Processing);
        $this->assertSame(PaymentIntentStatus::Processing, $intent->status());
    }

    public function test_created_can_be_cancelled_or_expired_without_an_active_attempt(): void
    {
        foreach ([PaymentIntentStatus::Cancelled, PaymentIntentStatus::Expired] as $target) {
            $intent = $this->intent();
            $intent->transitionTo($target);
            $this->assertSame($target, $intent->status());
        }
    }

    public function test_processing_can_finish_with_trusted_provider_evidence(): void
    {
        foreach ([PaymentIntentStatus::Succeeded, PaymentIntentStatus::Failed] as $target) {
            $intent = $this->intent();
            $intent->transitionTo(PaymentIntentStatus::Processing);
            $intent->transitionTo($target, trustedProviderEvidence: true);
            $this->assertSame($target, $intent->status());
        }
    }

    public function test_terminal_states_cannot_be_reopened(): void
    {
        foreach ([PaymentIntentStatus::Succeeded, PaymentIntentStatus::Failed, PaymentIntentStatus::Cancelled, PaymentIntentStatus::Expired] as $terminal) {
            $intent = $this->intent();
            if ($terminal === PaymentIntentStatus::Succeeded || $terminal === PaymentIntentStatus::Failed) {
                $intent->transitionTo(PaymentIntentStatus::Processing);
                $intent->transitionTo($terminal, trustedProviderEvidence: true);
            } else {
                $intent->transitionTo($terminal);
            }

            try {
                $intent->transitionTo(PaymentIntentStatus::Processing);
                $this->fail('A terminal intent was reopened.');
            } catch (InvalidPaymentTransition) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_processing_cannot_finish_without_provider_evidence(): void
    {
        $intent = $this->intent();
        $intent->transitionTo(PaymentIntentStatus::Processing);

        $this->expectException(DomainException::class);
        $intent->transitionTo(PaymentIntentStatus::Succeeded);
    }

    private function intent(): PaymentIntent
    {
        return new PaymentIntent(
            publicId: '01JTESTPAYMENTINTENT0000000000',
            productId: 1,
            sourceSubdomain: 'company-a',
            externalReference: 'order-1',
            money: new Money('100.00', 'EGP', 2),
            description: 'test',
            metadata: [],
            expiresAt: null,
        );
    }
}
