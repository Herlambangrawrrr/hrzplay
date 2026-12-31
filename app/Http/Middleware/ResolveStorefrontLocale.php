<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResolveStorefrontLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $previous = app()->getLocale();
        app()->setLocale($request->cookie('hrz_locale') === 'en' ? 'en' : 'id');

        try {
            return $next($request);
        } finally {
            app()->setLocale($previous);
        }
    }
}
