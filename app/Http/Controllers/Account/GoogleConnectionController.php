<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Auth\HandlesHrzAuth;
use App\Http\Controllers\Controller;
use App\Services\Account\GoogleConnection;
use App\Services\Account\IdentityGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as ExternalRedirect;
use Throwable;

final class GoogleConnectionController extends Controller
{
    use HandlesHrzAuth;

    private function failed(): RedirectResponse
    {
        return redirect()->route('account.profile')->withErrors([
            'identity' => 'Sambungan tidak berubah. Periksa akun Google dan kata sandi, lalu mulai lagi.',
        ]);
    }

    public function start(Request $request): ExternalRedirect
    {
        $request->session()->forget([GoogleConnection::KEY, 'state']);
        if ($request->user('web')->google_id !== null || !GoogleConnection::configured()) {
            return $this->failed();
        }

        try {
            $response = Socialite::driver('google')->scopes(['openid', 'profile', 'email'])
                ->with(['prompt' => 'select_account'])->redirect();
            $state = $request->session()->get('state');
            if (!is_string($state) || $state === '') {
                return $this->failed();
            }
            GoogleConnection::stage($request, 'oauth', ['state_digest' => hash('sha256', $state)]);

            return $response;
        } catch (Throwable) {
            $request->session()->forget('state');

            return $this->failed();
        }
    }

    // Called from the registered callback only for a customer-initiated OAuth flow.
    public function callback(Request $request): RedirectResponse
    {
        $user = $request->user('web');
        abort_unless($user && $user->role === 'customer', 403);
        $pending = GoogleConnection::pending($request);
        $flow = $request->session()->pull(GoogleConnection::KEY);
        $state = $request->query('state');
        if (($pending['action'] ?? null) !== 'oauth' || $user->google_id !== null
            || $this->overLimit('profile-google-return', (string) $user->getKey(), 8)
            || $request->has('error') || !is_string($state)
            || !hash_equals($flow['state_digest'], hash('sha256', $state))) {
            $request->session()->forget('state');

            return $this->failed();
        }
        try {
            // Socialite must also consume and check its own state.
            $identity = $this->googleIdentity(Socialite::driver('google')->user());
        } catch (Throwable) {
            return $this->failed();
        } finally {
            $request->session()->forget('state');
        }

        if (!$identity || $this->emailAddress($user->email) !== $identity[1]) {
            return $this->failed();
        }
        GoogleConnection::stage($request, 'connect', [
            'subject' => $identity[0], 'authoritative' => $identity[2],
        ]);

        return redirect()->route('account.profile')->with('profile_notice', 'Akun Google cocok. Konfirmasikan untuk menautkan.');
    }

    public function prepare(Request $request): RedirectResponse
    {
        $request->session()->forget([GoogleConnection::KEY, 'state']);
        if ($request->user('web')->google_id === null || !IdentityGuard::password($request)) {
            return $this->failed();
        }
        GoogleConnection::stage($request, 'disconnect');

        return redirect()->route('account.profile')->with('profile_notice', 'Kata sandi sesuai. Tinjau konfirmasi Google.');
    }

    public function confirm(Request $request): RedirectResponse
    {
        if (!GoogleConnection::complete($request)) {
            return $this->failed();
        }

        return redirect()->route('account.profile')->with('profile_notice', $request->user('web')->google_id === null
            ? 'Sambungan Google dilepas. Masuk dengan email dan kata sandi.' : 'Akun Google terhubung.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget([GoogleConnection::KEY, 'state']);

        return redirect()->route('account.profile')->with('profile_notice', 'Konfirmasi Google dibatalkan.');
    }
}
