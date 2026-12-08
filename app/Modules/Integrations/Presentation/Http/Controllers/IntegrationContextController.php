<?php

namespace App\Modules\Integrations\Presentation\Http\Controllers;

use App\Modules\Integrations\Application\UseCases\GetIntegrationContext;
use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class IntegrationContextController
{
    public function __construct(private readonly GetIntegrationContext $getContext) {}

    public function __invoke(Request $request): JsonResponse
    {
        $client = $request->attributes->get('integration.client');

        abort_unless($client instanceof ProductApiClient, 401);

        return response()->json([
            'success' => true,
            'message' => 'Integration context resolved.',
            'data' => $this->getContext->execute($client),
            'errors' => null,
            'request_id' => $request->attributes->get('request_id'),
        ]);
    }
}
