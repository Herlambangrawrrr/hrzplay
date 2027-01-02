<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

final class RequireMlbbConfirmation
{
    public function handle(Request $request, Closure $next): Response
    {
        $game = $request->route('game');
        $slug = is_object($game) ? $game->slug : $game;
        if (!$request->routeIs('orders.store') || $slug !== 'mobile-legends') {
            return $next($request);
        }

        $proof = $request->input('mlbb_proof');
        $data = is_string($proof) && preg_match('/^[A-Za-z0-9]{48}$/D', $proof)
            ? Cache::get('hrz:live:v2:' . $proof) : null;
        $invalid = !\App\Services\PlayerVerification::valid($request, $data, 'mobile-legends')
            || !is_string($data['user_id'] ?? null) || !preg_match('/^[0-9]{5,15}$/D', $data['user_id'])
            || !is_string($data['zone_id'] ?? null) || !preg_match('/^[0-9]{3,6}$/D', $data['zone_id'])
            || !is_string($data['nickname'] ?? null) || trim($data['nickname']) === ''
            || mb_strlen($data['nickname']) > 128
            || $data['user_id'] !== $request->input('user_id')
            || $data['zone_id'] !== $request->input('zone_id');

        // Only an exact, already committed retry can proceed without a fresh proof.
        $request->attributes->set('hrz.mlbb.verified', !$invalid);
        $request->request->remove('mlbb_proof');
        if ($request->isJson()) {
            $request->json()->remove('mlbb_proof');
        }

        return $next($request);
    }
}
