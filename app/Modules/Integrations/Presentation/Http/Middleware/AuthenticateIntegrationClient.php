<?php

namespace App\Modules\Integrations\Presentation\Http\Middleware;

use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateIntegrationClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $client = Auth::guard('api')->client();

        if ($client === null) {
            return $this->unauthorized($request);
        }

        $mapping = ProductApiClient::query()
            ->with('product')
            ->where('oauth_client_id', (string) $client->getKey())
            ->usable()
            ->first();

        if ($mapping === null) {
            return $this->unauthorized($request);
        }

        $request->attributes->set('integration.client', $mapping);
        $request->attributes->set('integration.oauth_client', $client);

        $response = $next($request);

        ProductApiClient::query()
            ->whereKey($mapping->getKey())
            ->update(['last_used_at' => now(), 'updated_at' => now()]);

        return $response;
    }

    private function unauthorized(Request $request): Response
    {
        return response()->json([
            'success' => false,
            'message' => 'Invalid or inactive client credentials.',
            'data' => null,
            'errors' => null,
            'request_id' => $request->attributes->get('request_id'),
        ], 401)->header('WWW-Authenticate', 'Bearer');
    }
}
