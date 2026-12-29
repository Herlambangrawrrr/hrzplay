<?php

namespace App\Services\Developer;

use App\Models\ApiKey;
use App\Models\User;
use Carbon\CarbonInterface;
use InvalidArgumentException;

final class ApiKeyService
{
    /**
     * Generate a new API key.
     */
    public function generate(
        User $user,
        string $name,
        int $rateLimit = 30,
        ?CarbonInterface $expiresAt = null
    ): array {

        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException(
                'Invalid API key name.'
            );
        }

        if ($rateLimit < 1 || $rateLimit > 30) {
            throw new InvalidArgumentException(
                'Rate limit must be between 1 and 30.'
            );
        }

        if ($expiresAt !== null && !$expiresAt->isFuture()) {
            throw new InvalidArgumentException(
                'Expiration must be in the future.'
            );
        }

        $plainKey = 'hrz_test_'.bin2hex(random_bytes(32));

        $apiKey = $user->apiKeys()->create([
            'name' => $name,
            'key_prefix' => substr($plainKey, 0, 17),
            'key_hash' => hash('sha256', $plainKey),
            'rate_limit' => $rateLimit,
            'expires_at' => $expiresAt,
        ]);

        return [
            'api_key' => $apiKey,
            'plain_text_key' => $plainKey,
        ];
    }

    /**
     * Resolve and validate an API key.
     */
    public function authenticate(string $plainKey): ?ApiKey
    {
        if (
            !preg_match(
                '/^hrz_test_[a-f0-9]{64}$/D',
                $plainKey
            )
        ) {
            return null;
        }

        $apiKey = ApiKey::query()
            ->where(
                'key_hash',
                hash('sha256', $plainKey)
            )
            ->whereNull('revoked_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->first();

        return $apiKey;
    }

    /**
     * Revoke an API key owned by the given user.
     */
    public function revoke(User $user, int $keyId): bool
    {
        return $user->apiKeys()
            ->whereKey($keyId)
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
            ]) === 1;
    }
}
