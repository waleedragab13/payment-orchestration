<?php

namespace App\Modules\Integrations\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class RequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $request->header('X-Request-Id');
        $requestId = is_string($requestId) && preg_match('/^[A-Za-z0-9._:-]{1,100}$/', $requestId)
            ? $requestId
            : (string) Str::uuid();

        $request->attributes->set('request_id', $requestId);

        return $next($request)->header('X-Request-Id', $requestId);
    }
}
