<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class LogHrzApiRequest
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $apiKey = $request->attributes->get('hrz_api_key');

        abort_unless($apiKey instanceof ApiKey, 401);

        $requestId = (string) Str::uuid();

        $startedAt = hrtime(true);

        $response = $next($request);

        $duration = (int) round(
            (hrtime(true) - $startedAt) / 1_000_000
        );

        $errorCode = null;

        if (
            $response instanceof JsonResponse &&
            $response->getStatusCode() >= 400
        ) {
            $payload = $response->getData(true);

            $code = data_get($payload, 'error.code');

            if (
                is_string($code) &&
                preg_match('/^[A-Z0-9_]{1,100}$/D', $code)
            ) {
                $errorCode = $code;
            }
        }

        try {
            $apiKey->requestLogs()->create([
                'request_id' => $requestId,
                'method' => $request->method(),
                'endpoint' => $request->route()?->uri() ?? 'unknown',
                'status_code' => $response->getStatusCode(),
                'response_time_ms' => $duration,
                'error_code' => $errorCode,
                'created_at' => now(),
            ]);

            $apiKey->forceFill([
                'last_used_at' => now(),
            ])->save();

        } catch (Throwable $exception) {

            logger()->warning('HRZ API logging failed.', [
                'request_id' => $requestId,
                'exception_type' => get_class($exception),
            ]);
        }

        $response->headers->set(
            'X-Request-ID',
            $requestId
        );

        $response->headers->set(
            'Cache-Control',
            'no-store'
        );

        return $response;
    }
}
