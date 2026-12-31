<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Auth\HandlesHrzAuth;
use App\Http\Controllers\Controller;
use App\Services\Account\ActiveSessions;
use App\Services\Account\CustomerPassword;
use App\Services\Account\IdentityGuard;
use App\Services\Account\ProfileEmail;
use App\Services\Account\SessionRegistry;
use App\View\CustomerIdentity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Throwable;

final class SecurityController extends Controller
{
    use HandlesHrzAuth;

    public function show(Request $request): View
    {
        $owner = $request->user('web');
        $page = $request->query('page', '1');
        abort_unless(is_string($page) && preg_match('/\A[1-9][0-9]{0,5}\z/', $page), 422);
        $devices = ActiveSessions::listing($request);
        foreach ($devices as $index => $item) {
            if ($item['ref'] !== null) {
                $devices[$index]['proof'] = IdentityGuard::form($request, 'revoke:'.$item['ref']);
            }
        }

        return view('account.security.index', [
            'customer' => CustomerIdentity::for($owner),
            'linked' => $owner->google_id !== null,
            'local' => $owner->local_password_set,
            'mailReady' => ProfileEmail::available(),
            'devices' => $devices,
            'passwordProof' => IdentityGuard::form($request, 'password'),
            'othersProof' => IdentityGuard::form($request, 'revoke:others'),
            'events' => DB::table('account_security_events')->where('user_id', $owner->getKey())
                ->where('occurred_at', '>=', now()->subDays(90)->timestamp)->orderByDesc('id')
                ->simplePaginate(10, ['kind', 'occurred_at'], 'page', (int) $page),
        ]);
    }

    private function validForm(Request $request, array $keys): bool
    {
        return !$request->query->count() && !$request->allFiles() && !$request->isJson()
            && !array_diff(array_keys($request->request->all()), array_merge(['_token', '_method'], $keys));
    }

    public function password(Request $request): RedirectResponse
    {
        $back = redirect()->route('account.security');
        if (!$this->validForm($request, ['proof', 'current_password', 'password', 'password_confirmation'])) {
            return $back->withErrors(['security' => 'Form tidak sesuai. Muat ulang halaman.']);
        }
        $validator = Validator::make($request->request->all(), [
            'password' => $this->passwordRules(),
            'password_confirmation' => ['bail', 'required', 'string', 'same:password'],
        ], $this->messages());
        if ($validator->fails()) {
            return $back->withErrors($validator);
        }
        if (!CustomerPassword::change($request, $validator->validated()['password'])) {
            return $back->withErrors(['security' => 'Periksa kata sandi saat ini, gunakan kata sandi berbeda, lalu coba lagi dengan formulir terbaru.']);
        }

        return $back->with('security_notice', 'password');
    }

    public function revoke(Request $request): RedirectResponse
    {
        $target = $request->post('target');
        $back = redirect()->route('account.security');
        if (!$this->validForm($request, ['proof', 'current_password', 'target']) || !is_string($target)
            || !preg_match('/\A(?:others|[0-9a-f]{64})\z/', $target) || !ActiveSessions::revoke($request, $target)) {
            return $back->withErrors(['sessions' => 'Sesi belum dicabut. Periksa kata sandi dan pilih kembali sesi aktif.']);
        }

        return $back->with('security_notice', $target === 'others' ? 'others' : 'one');
    }

    // Only the mailbox holder can finish setup through the guest password broker.
    public function setup(Request $request): RedirectResponse
    {
        $owner = $request->user('web');
        $email = $this->emailAddress($owner->email);
        $failure = fn () => redirect()->route('account.security')->withErrors([
            'setup' => 'Tautan belum dikirim. Coba lagi nanti atau gunakan Lupa kata sandi.',
        ]);
        if (!$this->validForm($request, []) || $owner->google_id === null || $owner->local_password_set === true
            || !ProfileEmail::available() || $this->overLimit('mail-ip', (string) $request->ip(), 10)
            || $this->overLimit('mail-address', $email, 3, 600)) {
            return $failure();
        }
        try {
            $result = Password::sendResetLink(['id' => $owner->getKey(), 'email' => $owner->email]);
        } catch (Throwable $e) {
            Log::warning('HRZPLAY password setup delivery failed.', ['type' => $e::class]);

            return $failure();
        }
        if ($result !== Password::RESET_LINK_SENT) {
            return $failure();
        }

        SessionRegistry::leave($request);
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Periksa email akunmu. Buka tautan untuk membuat atau mengatur ulang kata sandi.');
    }
}
