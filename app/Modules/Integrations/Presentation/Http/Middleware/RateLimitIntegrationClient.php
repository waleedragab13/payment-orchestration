<?php

namespace App\Modules\Integrations\Presentation\Http\Middleware;

use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

final class RateLimitIntegrationClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $client = $request->attributes->get('integration.client');

        if (! $client instanceof ProductApiClient) {
            return response()->json([
                'success' => false,
                'message' => 'Integration client context is missing.',
                'data' => null,
                'errors' => null,
                'request_id' => $request->attributes->get('request_id'),
            ], 401);
        }

        $key = 'integration-api:'.$client->public_id;
        $maxAttempts = (int) config('integrations.rate_limit_per_minute', 60);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return response()->json([
                'success' => false,
                'message' => 'Too many requests.',
                'data' => null,
                'errors' => null,
                'request_id' => $request->attributes->get('request_id'),
            ], 429)->header('Retry-After', (string) RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
