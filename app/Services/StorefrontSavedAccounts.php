<?php
namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Http\Request;

final class StorefrontSavedAccounts
{
    public function forGame(Request $request, object $game): Collection
    {
        $customer = $request->user('web');
        if (!$customer || $customer->role !== 'customer' || !in_array($game->slug, ['roblox', 'mobile-legends'], true)
            || !config('games.availability.'.$game->slug, false)) return collect();
        return $customer->savedGameAccounts()->where('game_id', $game->id)
            ->orderByDesc('is_favorite')->orderByDesc('id')->get();
    }
}
