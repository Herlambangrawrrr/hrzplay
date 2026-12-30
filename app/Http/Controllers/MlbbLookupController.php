<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class MlbbLookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $ids = $request->validate([
            'user_id' => ['required', 'string', 'regex:/^[0-9]{5,15}$/D'],
            'zone_id' => ['required', 'string', 'regex:/^[0-9]{3,6}$/D'],
            'nickname' => ['prohibited'],
        ]);
        $send = static fn(array $body, int $code = 200) =>
            response()->json($body, $code)->header('Cache-Control', 'private, no-store');
        if (!config('games.availability.mobile-legends', false) || !Game::query()
            ->where('slug', 'mobile-legends')->where('is_active', true)->where('status', 'available')->exists()) {
            return $send(['error'=>'game_unavailable'], 404);
        }
        $key = trim((string) config('hrz_order.ggapi_key'));
        if ($key === '') {
            return $send(['error'=>'not_configured'], 503);
        }

        $session = $request->session()->getId();
        $slot = 'hrz:recent:v2:'.hash('sha256', $session.'|'.$ids['user_id'].'|'.$ids['zone_id']);
        $name = Cache::get($slot);
        if ($name === null) {
            try {
                $result = Http::acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(12)
                    ->withHeaders(['x-ggapi-co-id'=>$key])
                    ->get('https://use.ggapi.co.id/api/game-check/validate', [
                        'game'=>'mobile-legends', 'user_id'=>$ids['user_id'], 'zone_id'=>$ids['zone_id'],
                    ]);
            } catch (ConnectionException $e) {
                return $send(['error'=>'connection'], 503);
            }
            if (in_array($result->status(), [401,403], true)) {
                return $send(['error'=>'provider_access'], 503);
            }
            if (in_array($result->status(), [402,429], true)) {
                return $send(['error'=>'provider_limit'], 503);
            }
            if (!$result->successful()) {
                return $send(['error'=>'upstream'], 502);
            }
            if ($result->json('found') === false) {
                return $send(['error'=>'not_found'], 404);
            }
            $name = $result->json('nickname');
            if ($result->json('found') !== true || !is_string($name) || trim($name)==='' || mb_strlen($name)>128) {
                return $send(['error'=>'unexpected_response'], 502);
            }
            $name = trim($name);
            Cache::put($slot, $name, 45);
        }

        $proof = Str::random(48);
        Cache::put('hrz:live:v2:'.$proof, [
            'session'=>$session, 'user_id'=>$ids['user_id'], 'zone_id'=>$ids['zone_id'], 'nickname'=>$name,
        ] + \App\Services\PlayerVerification::context($request, 'mobile-legends'), 600);
        return $send(['nickname'=>$name, 'proof'=>$proof, 'ttl'=>600]);
    }
}
