<?php

namespace App\Http\Controllers\Developer;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Services\Developer\ApiKeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ApiKeyController extends Controller
{
    public function __construct(
        private ApiKeyService $apiKeys
    ) {}

    /**
     * List API keys owned by the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $keys = $request->user()
            ->apiKeys()
            ->latest('id')
            ->paginate(20)
            ->through(fn (ApiKey $key) => $this->serializeKey($key));

        return response()->json([
            'success' => true,
            'data' => $keys,
        ]);
    }

    /**
     * Generate a new sandbox API key.
     */
    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'name' => is_string($request->input('name'))
                ? trim($request->input('name'))
                : $request->input('name'),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'expiration' => [
                'required',
                Rule::in(['7', '30', '90', 'never']),
            ],

            'rate_limit' => [
                'required',
                'integer',
                'min:1',
                'max:30',
            ],
        ]);

        $expiresAt = $validated['expiration'] === 'never'
            ? null
            : now()->addDays((int) $validated['expiration']);

        $result = $this->apiKeys->generate(
            user: $request->user(),
            name: $validated['name'],
            rateLimit: (int) $validated['rate_limit'],
            expiresAt: $expiresAt,
        );

        return response()->json([
            'success' => true,
            'message' => 'API key berhasil dibuat.',
            'data' => [
                'api_key' => $this->serializeKey(
                    $result['api_key']
                ),
                'plain_text_key' => $result['plain_text_key'],
            ],
        ], 201)->header('Cache-Control', 'no-store, private');
    }

    /**
     * Permanently revoke an owned API key.
     */
    public function revoke(
        Request $request,
        int $id
    ): JsonResponse {
        $key = $request->user()
            ->apiKeys()
            ->whereKey($id)
            ->firstOrFail();

        if ($key->isRevoked()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'KEY_ALREADY_REVOKED',
                    'message' => 'API key sudah dinonaktifkan.',
                ],
            ], 409);
        }

        $revoked = $this->apiKeys->revoke(
            $request->user(),
            $key->id
        );

        if (!$revoked) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'KEY_ALREADY_REVOKED',
                    'message' => 'API key tidak dapat dinonaktifkan kembali.',
                ],
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'API key berhasil dinonaktifkan.',
            'data' => $this->serializeKey($key->refresh()),
        ]);
    }

    /**
     * Expose only safe API key metadata.
     */
    private function serializeKey(ApiKey $key): array
    {
        return [
            'id' => $key->id,
            'name' => $key->name,
            'key_prefix' => $key->key_prefix,
            'rate_limit' => $key->rate_limit,

            'status' => match (true) {
                $key->isRevoked() => 'revoked',
                $key->isExpired() => 'expired',
                default => 'active',
            },

            'created_at' => $key->created_at?->toIso8601String(),
            'expires_at' => $key->expires_at?->toIso8601String(),
            'last_used_at' => $key->last_used_at?->toIso8601String(),
            'revoked_at' => $key->revoked_at?->toIso8601String(),
        ];
    }
}
