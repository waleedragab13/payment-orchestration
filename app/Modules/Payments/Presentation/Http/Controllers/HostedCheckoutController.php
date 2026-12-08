<?php

namespace App\Modules\Payments\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use App\Modules\PaymentGateways\Infrastructure\Exceptions\GatewayException;
use App\Modules\Payments\Application\DTOs\CreateHostedCheckoutData;
use App\Modules\Payments\Application\Exceptions\CheckoutIdempotencyConflict;
use App\Modules\Payments\Application\Exceptions\CheckoutOutcomeUnknown;
use App\Modules\Payments\Application\UseCases\CreateHostedCheckout;
use App\Modules\Payments\Domain\Services\CanonicalRequestHasher;
use App\Modules\Payments\Presentation\Http\Requests\CreateHostedCheckoutRequest;
use Illuminate\Http\JsonResponse;

final class HostedCheckoutController extends Controller
{
    public function __construct(private readonly CreateHostedCheckout $checkout) {}

    public function store(CreateHostedCheckoutRequest $request, string $publicId): JsonResponse
    {
        $client = $request->attributes->get('integration.client');
        abort_unless($client instanceof ProductApiClient, 401);
        if (! is_string($request->header('Idempotency-Key')) || trim((string) $request->header('Idempotency-Key')) === '') {
            return $this->error('The Idempotency-Key header is required.', 422, $request);
        }
        $payload = $request->validated();
        $returnUrl = $payload['return_url'] ?? null;

        if ($returnUrl !== null && ! in_array($returnUrl, $client->product?->allowed_callback_urls ?? [], true)) {
            return $this->error('The return URL is not allowlisted for this product.', 422, $request);
        }

        try {
            $result = $this->checkout->execute(new CreateHostedCheckoutData(
                productId: $client->product_id,
                paymentIntentPublicId: $publicId,
                clientScope: (string) $client->oauth_client_id,
                idempotencyKey: (string) $request->header('Idempotency-Key'),
                requestHash: CanonicalRequestHasher::hash($payload),
                gatewayCode: $payload['gateway'],
                environment: $payload['environment'] ?? null,
                paymentMethod: $payload['payment_method'],
                billingData: $payload['billing_data'],
                redirectionUrl: $returnUrl,
                metadata: $payload['metadata'] ?? [],
                correlationId: $request->header('X-Correlation-Id'),
            ));
        } catch (CheckoutIdempotencyConflict|CheckoutOutcomeUnknown $exception) {
            return $this->error($exception->getMessage(), 409, $request);
        } catch (GatewayException $exception) {
            return $this->error($exception->getMessage(), 502, $request);
        }

        return $this->success($result->data, $result->replayed ? 200 : 201, $result->replayed, $request);
    }

    private function success(array $data, int $status, bool $replayed, CreateHostedCheckoutRequest $request): JsonResponse
    {
        $response = response()->json([
            'success' => true,
            'message' => null,
            'data' => $data,
            'errors' => null,
            'request_id' => $request->attributes->get('request_id'),
        ], $status);

        return $replayed ? $response->header('Idempotent-Replayed', 'true') : $response;
    }

    private function error(string $message, int $status, CreateHostedCheckoutRequest $request): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => null,
            'request_id' => $request->attributes->get('request_id'),
        ], $status);
    }
}
