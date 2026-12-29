<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

final class HrzApiRateLimit
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $apiKey = $request->attributes->get('hrz_api_key');

        abort_unless($apiKey instanceof ApiKey, 401);

        $identifier = 'hrz:api:key:'.$apiKey->id;

        $limit = max(1, min(30, $apiKey->rate_limit));

        if (RateLimiter::tooManyAttempts($identifier, $limit)) {

            $retryAfter = RateLimiter::availableIn($identifier);

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'RATE_LIMIT_EXCEEDED',
                    'message' => 'Too many API requests.',
                    'retry_after' => $retryAfter,
                ],
            ], 429)->withHeaders([
                'Retry-After' => $retryAfter,
                'X-RateLimit-Limit' => $limit,
                'X-RateLimit-Remaining' => 0,
                'Cache-Control' => 'no-store',
            ]);
        }

        RateLimiter::hit($identifier, 60);

        $response = $next($request);

        $response->headers->set(
            'X-RateLimit-Limit',
            (string) $limit
        );

        $response->headers->set(
            'X-RateLimit-Remaining',
            (string) RateLimiter::remaining($identifier, $limit)
        );

        return $response;
    }
}
