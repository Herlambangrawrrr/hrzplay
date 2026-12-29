<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\GameLookup\RobloxLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class RobloxApiController extends Controller
{
    public function __construct(
        private RobloxLookupService $roblox
    ) {}

    public function lookup(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'username' => [
                'bail',
                'required',
                'string',
                'regex:/^[a-zA-Z0-9_]{3,20}$/D',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => $validator->errors()->first(),
                    'details' => $validator->errors(),
                ],
            ], 422)->header('Cache-Control', 'no-store');
        }

        try {
            $profile = $this->roblox->profile(
                $validator->validated()['username']
            );

            return response()->json([
                'success' => true,
                'game' => 'roblox',
                'data' => [
                    'id' => $profile['id'],
                    'username' => $profile['name'],
                    'display_name' => $profile['display'],
                    'avatar' => $profile['avatar'],
                ],
                'meta' => [
                    'version' => 'v1',
                    'provider' => 'roblox',
                    'timestamp' => now()->toIso8601String(),
                ],
            ])->header('Cache-Control', 'no-store');

        } catch (HttpExceptionInterface $e) {
            $status = $e->getStatusCode();

            $code = match ($status) {
                422 => 'ACCOUNT_NOT_FOUND',
                429 => 'PROVIDER_RATE_LIMIT',
                503 => 'PROVIDER_UNAVAILABLE',
                default => 'LOOKUP_FAILED',
            };

            return response()->json([
                'success' => false,
                'game' => 'roblox',
                'error' => [
                    'code' => $code,
                    'message' => $e->getMessage(),
                ],
            ], $status)->header('Cache-Control', 'no-store');
        }
    }
}
