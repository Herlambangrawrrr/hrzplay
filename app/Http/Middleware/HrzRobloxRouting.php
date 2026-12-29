<?php

namespace App\Http\Middleware;

use App\Http\Controllers\HrzRobloxController;
use Closure;
use Illuminate\Http\Request;

final class HrzRobloxRouting
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->routeIs('orders.*', 'games.show') && ! $request->is('orders/*/payment', 'games/*/orders')) {
            return $next($request);
        }
        $game = $request->route('game') ?? $request->route('slug');
        $slug = is_object($game) ? ($game->slug ?? '') : $game;
        if (strtolower(trim((string) $slug)) === 'roblox') {
            // Pertahankan URL dan nama route katalog lama, termasuk saat route:cache aktif.
            if ($request->routeIs('games.show')) {
                return app(HrzRobloxController::class)->index();
            }
            abort_if($request->routeIs('orders.store') || $request->is('games/*/orders'), 409, 'Muat ulang halaman Roblox.');
        }
        $code = strtoupper(trim((string) ($request->route('orderCode') ?? $request->segment(2))));
        if (preg_match('/^HRZR[SP][A-F0-9]{24}$/D', $code)) {
            if ($request->routeIs('orders.show')) {
                return redirect()->route('hrz.rbx.receipt', ['ref' => $code]);
            }
            abort_if($request->routeIs('orders.payment.create') || $request->is('orders/*/payment'), 409);
        }

        return $next($request);
    }
}
