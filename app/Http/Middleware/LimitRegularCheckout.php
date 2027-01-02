<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

final class LimitRegularCheckout
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $ip = (string) $request->ip();
        $buckets = $user
            ? ['customer:'.$user->getAuthIdentifier() => 8]
            : ['session:'.$request->session()->getId() => 8, 'guest-ip:'.$ip => 32];
        $buckets['shared-ip:'.$ip] = 80;

        foreach ($buckets as $identity => $limit) {
            $key = 'hrz:checkout:'.hash_hmac('sha256', $identity, config('app.key'));
            // Decide on the increment result, including simultaneous attempts.
            $hits = RateLimiter::hit($key, 60);
            if ($hits < 1 || $hits > $limit) {
                $seconds = max(1, RateLimiter::availableIn($key));
                $message = __('checkout.throttled', ['seconds' => $seconds]);
                $headers = ['Retry-After' => $seconds, 'Cache-Control' => 'private, no-store'];

                return $request->expectsJson()
                    ? response()->json(['message' => $message], 429, $headers)
                    : response($message, 429, $headers + ['Content-Type' => 'text/plain; charset=UTF-8']);
            }
        }

        return $next($request);
    }
}
