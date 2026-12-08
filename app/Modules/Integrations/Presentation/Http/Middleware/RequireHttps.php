<?php

namespace App\Modules\Integrations\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production') && ! $request->isSecure()) {
            return response()->json([
                'success' => false,
                'message' => 'HTTPS is required.',
                'data' => null,
                'errors' => null,
            ], 400);
        }

        return $next($request);
    }
}
