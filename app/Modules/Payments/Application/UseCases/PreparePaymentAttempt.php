<?php

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Payments\Application\DTOs\PreparePaymentAttemptData;
use App\Modules\Payments\Domain\Contracts\PaymentIntentRepository;
use App\Modules\Payments\Domain\Entities\PaymentAttempt;
use App\Modules\Payments\Domain\Enums\PaymentAttemptStatus;
use App\Modules\Payments\Domain\Enums\PaymentIntentStatus;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentAttemptRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/** Allocates a local attempt only; it never calls a gateway. */
final class PreparePaymentAttempt
{
    public function __construct(private readonly PaymentIntentRepository $intents) {}

    public function execute(PreparePaymentAttemptData $data): PaymentAttemptRecord
    {
        return DB::transaction(function () use ($data): PaymentAttemptRecord {
            $intent = $this->intents->findByPublicId($data->productId, $data->paymentIntentPublicId, true);
            abort_unless($intent, 404);

            $intentStatus = PaymentIntentStatus::from($intent->status);
            if (! in_array($intentStatus, [PaymentIntentStatus::Created, PaymentIntentStatus::Processing], true)) {
                throw new RuntimeException('A payment attempt cannot be prepared for a finalized payment intent.');
            }

            $gatewayAssignment = DB::table('product_payment_gateway_accounts')
                ->where('product_id', $data->productId)
                ->where('payment_gateway_account_id', $data->paymentGatewayAccountId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();
            abort_unless($gatewayAssignment, 422, 'The gateway account is not assigned to this product.');

            // The intent row lock serializes allocation for this intent. The unique
            // (payment_intent_id, attempt_number) constraint remains the final guard.
            $nextNumber = ((int) PaymentAttemptRecord::query()
                ->where('payment_intent_id', $intent->getKey())
                ->max('attempt_number')) + 1;

            $attempt = new PaymentAttempt(
                publicId: (string) Str::ulid(),
                productId: $data->productId,
                paymentIntentId: $intent->getKey(),
                paymentGatewayAccountId: $data->paymentGatewayAccountId,
                attemptNumber: $nextNumber,
                money: $intent->money(),
                status: PaymentAttemptStatus::Initiated,
            );

            return PaymentAttemptRecord::query()->create([
                'public_id' => $attempt->publicId,
                'product_id' => $attempt->productId,
                'payment_intent_id' => $attempt->paymentIntentId,
                'payment_gateway_account_id' => $attempt->paymentGatewayAccountId,
                'attempt_number' => $attempt->attemptNumber,
                'amount' => $attempt->money->amount,
                'currency_code' => $attempt->money->currency,
                'status' => $attempt->status()->value,
                'started_at' => now(),
            ]);
        }, 3);
    }
}
