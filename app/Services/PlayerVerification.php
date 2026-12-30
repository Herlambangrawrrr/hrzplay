<?php

namespace App\Services;

use Illuminate\Http\Request;

final class PlayerVerification
{
    public static function context(Request $request, string $game): array
    {
        return ['game' => $game, 'customer_id' => $request->user()?->getAuthIdentifier(),
            'verified_at' => now()->timestamp];
    }

    public static function valid(Request $request, mixed $data, string $game): bool
    {
        if (!$request->hasSession() || !is_array($data)) return false;
        $time = $data['verified_at'] ?? null;
        return ($data['game'] ?? null) === $game
            && array_key_exists('customer_id', $data)
            && $data['customer_id'] === $request->user()?->getAuthIdentifier()
            && ($data[$game === 'roblox' ? 'sid' : 'session'] ?? null) === $request->session()->getId()
            && is_int($time) && $time <= now()->timestamp && $time > now()->timestamp - 600;
    }

    public static function robloxIdentity(mixed $profile): bool
    {
        return is_array($profile)
            && is_string($profile['id'] ?? null) && preg_match('/^[1-9][0-9]{0,19}$/D', $profile['id'])
            && is_string($profile['name'] ?? null) && preg_match('/^[A-Za-z0-9_]{3,20}$/D', $profile['name'])
            && is_string($profile['display'] ?? null) && trim($profile['display']) !== ''
            && mb_strlen($profile['display']) <= 128;
    }
}
