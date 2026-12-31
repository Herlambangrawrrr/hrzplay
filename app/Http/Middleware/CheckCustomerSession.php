<?php

namespace App\Http\Middleware;

use App\Services\Account\SecurityEvent;
use App\Services\Account\SessionRegistry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class CheckCustomerSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();
        if ($user?->role === 'customer' && SessionRegistry::enabled()) {
            if ($guard->viaRemember()) {
                // SessionGuard has already regenerated the ID after validating the recaller.
                SessionRegistry::admit($request, $user, SecurityEvent::Remembered);
            } elseif (!SessionRegistry::valid($request, $user, true)) {
                $guard->logoutCurrentDevice();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return ($request->expectsJson()
                    ? response()->json(['message' => 'Sesi berakhir. Silakan masuk kembali.'], 401)
                    : redirect()->route('login')->with('error', 'Sesi berakhir. Silakan masuk kembali.'))
                    ->header('Cache-Control', 'private, no-store');
            }
            $request->attributes->set('hrz.grant_checked', true);
        }

        return $next($request);
    }
}
