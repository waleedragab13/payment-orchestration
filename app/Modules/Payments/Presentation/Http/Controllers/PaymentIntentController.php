<?php

namespace App\Modules\Payments\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use App\Modules\Payments\Application\DTOs\CreatePaymentIntentData;
use App\Modules\Payments\Application\UseCases\CancelPaymentIntent;
use App\Modules\Payments\Application\UseCases\CreatePaymentIntent;
use App\Modules\Payments\Domain\Exceptions\InvalidPaymentTransition;
use App\Modules\Payments\Domain\Exceptions\UnsafePaymentCancellation;
use App\Modules\Payments\Domain\Services\CanonicalRequestHasher;
use App\Modules\Payments\Infrastructure\Persistence\Eloquent\PaymentIntentRecord;
use App\Modules\Payments\Presentation\Http\Requests\StorePaymentIntentRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class PaymentIntentController extends Controller
{
    public function __construct(
        private readonly CreatePaymentIntent $create,
        private readonly CancelPaymentIntent $cancel,
    ) {}

    public function store(StorePaymentIntentRequest $request): JsonResponse
    {
        $client = $request->attributes->get('integration.client');
        abort_unless($client instanceof ProductApiClient, 401);
        $payload = $request->canonicalPayload();
        try {
            $result = $this->create->execute(new CreatePaymentIntentData(
                productId: $client->product_id,
                clientScope: (string) $client->oauth_client_id,
                idempotencyKey: $request->idempotencyKey(),
                requestHash: CanonicalRequestHasher::hash($payload),
                sourceSubdomain: $payload['source_subdomain'],
                externalReference: $payload['external_reference'],
                amount: $payload['amount'],
                currencyCode: $payload['currency'],
                description: $payload['description'],
                metadata: $payload['metadata'] ?? [],
                correlationId: $request->header('X-Correlation-Id'),
            ));
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['amount' => [$exception->getMessage()]]);
        }

        return $this->success($result->intent->toPublicArray(), $result->replayed ? 200 : 201, $result->replayed);
    }

    public function index(Request $request): JsonResponse
    {
        $client = $request->attributes->get('integration.client');
        abort_unless($client instanceof ProductApiClient, 401);
        $page = PaymentIntentRecord::query()
            ->forProduct($client->product_id)
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->string('external_reference')->toString(), fn ($query, string $reference) => $query->where('external_reference', $reference))
            ->latest('id')
            ->paginate(min(max($request->integer('per_page', 25), 1), 100));

        return response()->json([
            'success' => true,
            'message' => null,
            'data' => collect($page->items())->map(fn (PaymentIntentRecord $intent): array => $intent->toPublicArray())->values(),
            'errors' => null,
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
            'request_id' => $request->attributes->get('request_id'),
        ]);
    }

    public function show(Request $request, string $publicId): JsonResponse
    {
        $client = $request->attributes->get('integration.client');
        abort_unless($client instanceof ProductApiClient, 401);
        $intent = PaymentIntentRecord::query()->forProduct($client->product_id)->where('public_id', $publicId)->with('attempts', 'statusHistory')->firstOrFail();

        return $this->success($intent->toPublicArray() + [
            'attempts' => $intent->attempts->map(fn ($attempt): array => [
                'public_id' => $attempt->public_id, 'attempt_number' => $attempt->attempt_number,
                'status' => $attempt->status, 'amount' => $attempt->money()->amount,
                'currency' => $attempt->currency_code, 'failure_code' => $attempt->failure_code,
                'failure_message' => $attempt->failure_message, 'started_at' => $attempt->started_at?->toISOString(),
                'completed_at' => $attempt->completed_at?->toISOString(),
            ])->values(),
            'status_history' => $intent->statusHistory->map(fn ($history): array => [
                'from_status' => $history->from_status, 'to_status' => $history->to_status,
                'source' => $history->source, 'created_at' => $history->created_at?->toISOString(),
            ])->values(),
        ]);
    }

    public function cancel(Request $request, string $publicId): JsonResponse
    {
        $client = $request->attributes->get('integration.client');
        abort_unless($client instanceof ProductApiClient, 401);
        try {
            $intent = $this->cancel->execute($client->product_id, $publicId, $request->header('X-Correlation-Id'));
        } catch (InvalidPaymentTransition|UnsafePaymentCancellation $exception) {
            throw new ConflictHttpException($exception->getMessage(), $exception);
        }

        return $this->success($intent->toPublicArray());
    }

    private function success(array $data, int $status = 200, bool $replayed = false): JsonResponse
    {
        $response = response()->json([
            'success' => true,
            'message' => null,
            'data' => $data,
            'errors' => null,
            'request_id' => request()->attributes->get('request_id'),
        ], $status);

        return $replayed ? $response->header('Idempotent-Replayed', 'true') : $response;
    }
}
