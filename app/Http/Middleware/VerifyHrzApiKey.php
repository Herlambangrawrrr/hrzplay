<?php

namespace App\Http\Middleware;

use App\Services\Developer\ApiKeyService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyHrzApiKey
{
    public function __construct(
        private ApiKeyService $apiKeys
    ) {}

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        if (
            !app()->environment('local', 'testing') ||
            !config('hrz_api.enabled')
        ) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'API_DISABLED',
                    'message' => 'API service is unavailable.',
                ],
            ], 503)->header('Cache-Control', 'no-store');
        }

        $provided = $request->header('X-API-Key');

        if (
            !is_string($provided) ||
            $provided === '' ||
            strlen($provided) > 100
        ) {
            return $this->unauthorized();
        }

        $apiKey = $this->apiKeys->authenticate($provided);

        if (!$apiKey) {
            return $this->unauthorized();
        }

        $request->attributes->set('hrz_api_key', $apiKey);

        return $next($request);
    }

    private function unauthorized(): Response
    {
        return response()->json([
            'success' => false,
            'error' => [
                'code' => 'UNAUTHORIZED',
                'message' => 'Invalid or missing API key.',
            ],
        ], 401)->header('Cache-Control', 'no-store');
    }
}
