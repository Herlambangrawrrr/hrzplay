<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserIsCustomer
{
    /**
     * Pasang setelah auth:web pada grup account.*.
     * Controller tetap membatasi setiap pesanan dan akun game ke pemiliknya.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user === null) {
            throw new AuthenticationException('Unauthenticated.', ['web']);
        }

        // Admin yang membuka halaman akun dari browser kembali ke dashboard.
        // Jangan mengalihkan permintaan JSON atau aksi perubahan data.
        if (
            $user->role === 'admin'
            && ($request->isMethod('GET') || $request->isMethod('HEAD'))
            && $request->acceptsHtml()
            && ! $request->expectsJson()
            && ! $request->isJson()
        ) {
            $response = redirect()->route('admin.dashboard');
        } else {
            abort_unless(
                $user->role === 'customer',
                403,
                'Halaman ini khusus pelanggan HRZPLAY.'
            );

            $response = $next($request);
        }

        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
