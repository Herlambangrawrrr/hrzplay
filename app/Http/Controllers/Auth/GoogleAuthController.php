<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Account\GoogleConnectionController;
use App\Services\Account\GoogleConnection;
use App\Models\User;
use App\Services\Account\IdentityGuard;
use App\Services\Account\SecurityEvent;
use App\Services\Account\SessionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    use HandlesHrzAuth;

    private const PENDING = 'hrz.google_link';

    private const CONFLICT = 'Google belum bisa digunakan untuk akun ini. Masuk dengan kata sandi atau gunakan pemulihan akun.';

    public function show(Request $request): RedirectResponse|View
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        $pending = $request->session()->get(self::PENDING);
        if ($pending && ($request->query('pilih') === 'lain' || $pending['until'] <= now()->timestamp)) {
            $request->session()->forget(self::PENDING);
            $pending = null;
        }

        return view('auth.google-login', ['pending' => $pending]);
    }

    public function showRegister(): RedirectResponse|View
    {
        return Auth::check() ? $this->redirectByRole(Auth::user()) : view('auth.register');
    }

    public function login(Request $request): RedirectResponse
    {
        abort_unless($request->isMethod('post'), 405);
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        $ip = (string) $request->ip();
        if ($this->overLimit('login-ip', $ip, 30)) {
            return $this->problem('Terlalu banyak percobaan masuk. Coba lagi dalam satu menit.');
        }

        $data = $this->formData($request);
        $email = $data['email'];
        $remember = $request->boolean('remember');
        $old = ['email' => Str::substr($email, 0, 255), 'remember' => $remember];
        $validation = Validator::make($data, [
            'email' => $this->emailRules(),
            'password' => ['bail', 'required', 'string', 'max:4096'],
        ], $this->messages());

        if ($validation->fails()) {
            return redirect()->route('login')->withErrors($validation)->withInput($old);
        }

        $key = $this->limitKey('login', $ip.'|'.$email);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return $this->problem("Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.")->withInput($old);
        }

        // ID Google bersumber dari sesi hasil callback Socialite, bukan dari formulir.
        $pending = $request->session()->get(self::PENDING);
        $link = $request->boolean('link_google');
        if ($link && (! $pending || $pending['until'] <= now()->timestamp ||
            $pending['email'] !== $email || ! is_string($request->input('link_ref')) ||
            ! hash_equals($pending['ref'], $request->input('link_ref')))) {
            $request->session()->forget(self::PENDING);

            return $this->problem('Konfirmasi tidak berlaku. Pilih Google lagi atau masuk dengan kata sandi.')->withInput($old);
        }

        if ($link) {
            $candidate = User::find($pending['user']);
            if (!$candidate || !hash_equals(IdentityGuard::binding($request, $candidate), $pending['binding'] ?? '')) {
                $request->session()->forget(self::PENDING);

                return $this->problem(self::CONFLICT);
            }
        }

        if (! Auth::attempt($validation->validated(), $remember)) {
            RateLimiter::hit($key, 60);

            return $this->problem('Email atau kata sandi tidak sesuai.')->withInput($old);
        }

        RateLimiter::clear($key);
        $request->session()->forget(self::PENDING);
        $request->session()->regenerate();
        $user = Auth::user();
        SessionRegistry::admit($request, $user, SecurityEvent::Login);
        $response = $this->redirectByRole($user);

        if ($link) {
            if ($user->role === 'customer') {
                return GoogleConnection::linkAtLogin($request, $pending)
                    ? $response->with('status', 'Akun Google berhasil dihubungkan.')
                    : $response->with('error', 'Kamu berhasil masuk, tetapi Google belum tertaut.');
            }

            $changed = 0;
            try {
                if ((string) $user->getKey() === $pending['user'] &&
                    ! User::where('google_id', $pending['google'])->exists()) {
                    // Jangan timpa tautan dari permintaan lain atau mengubah peran.
                    $changes = ['google_id' => $pending['google']];
                    if ($pending['authoritative'] && ! $user->email_verified_at) {
                        $changes['email_verified_at'] = now();
                    }
                    $changed = User::whereKey($user->getKey())->whereNull('google_id')
                        ->where('email', $email)->update($changes);
                }
            } catch (UniqueConstraintViolationException) {
                // Login lokal sah, tetapi penautan tidak boleh menimpa akun lain.
            }

            if ($changed !== 1) {
                return $response->with('error', 'Kamu berhasil masuk, tetapi Google belum tertaut.');
            }
            $user->refresh();

            return $response->with('status', 'Akun Google berhasil dihubungkan.');
        }

        return $response;
    }

    public function register(Request $request): RedirectResponse
    {
        abort_unless($request->isMethod('post'), 405);
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        if ($this->overLimit('register', (string) $request->ip(), 6)) {
            return redirect()->route('register')->with('error', 'Terlalu banyak permintaan. Coba lagi dalam satu menit.');
        }

        $data = $this->formData($request);
        $data['name'] = is_string($request->input('name')) ? trim($request->input('name')) : '';
        $old = ['email' => Str::substr($data['email'], 0, 255), 'name' => Str::substr($data['name'], 0, 120)];
        $validation = Validator::make($data, [
            'name' => ['bail', 'required', 'string', 'max:120'],
            'email' => $this->emailRules(),
            'password' => $this->passwordRules(),
            'password_confirmation' => ['bail', 'required', 'string', 'same:password'],
        ], $this->messages());

        if ($validation->fails()) {
            return redirect()->route('register')->withErrors($validation)->withInput($old);
        }

        $duplicate = fn () => redirect()->route('register')->withInput($old)
            ->withErrors(['email' => 'Email ini sudah terdaftar. Silakan masuk.']);

        if (User::whereRaw('LOWER(email) = ?', [$data['email']])->exists()) {
            return $duplicate();
        }

        $user = new User;
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->local_password_set = true;
        $user->password = Hash::make($data['password']);
        $user->role = 'customer';
        $user->email_verified_at = null;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            return $duplicate();
        }

        return $this->signIn($request, $user)->with('status', 'Akun berhasil dibuat.');
    }

    public function redirectToGoogle(Request $request): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        $request->session()->forget(self::PENDING);
        if ($this->overLimit('google-start', (string) $request->ip(), 20)) {
            return $this->problem('Coba masuk dengan Google lagi dalam satu menit.');
        }

        return Socialite::driver('google')->scopes(['openid', 'profile', 'email'])
            ->with(['prompt' => 'select_account'])->redirect();
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        if ($request->session()->get(GoogleConnection::KEY.'.action') === 'oauth') {
            return app(GoogleConnectionController::class)->callback($request)
                ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
        }
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        $request->session()->forget(self::PENDING);
        if ($this->overLimit('google-return', (string) $request->ip(), 25)) {
            return $this->problem('Coba masuk dengan Google lagi dalam satu menit.');
        }

        if ($request->has('error')) {
            $request->session()->forget('state');

            return $this->problem('Proses masuk dengan Google dibatalkan. Kamu bisa mencoba lagi.');
        }

        try {
            // Pertahankan validasi state bawaan Socialite.
            $profile = Socialite::driver('google')->user();
            $identity = $this->googleIdentity($profile);
        } catch (Throwable $exception) {
            Log::warning('HRZPLAY Google callback gagal.', ['type' => $exception::class]);

            return $this->problem('Sesi Google gagal atau kedaluwarsa. Coba masuk lagi.');
        }

        if (!$identity) {
            return $this->problem('Gunakan akun Google dengan email terverifikasi.');
        }
        [$google, $email, $authoritative] = $identity;
        $linked = User::where('google_id', $google)->limit(2)->get();
        if ($linked->isNotEmpty()) {
            $user = $linked->first();
            if ($linked->count() !== 1 || ! hash_equals((string) $user->google_id, $google)
                || $this->emailAddress($user->email) !== $email) {
                return $this->problem(self::CONFLICT);
            }

            return $this->signIn($request, $user);
        }

        $local = User::whereRaw('LOWER(email) = ?', [$email])->limit(2)->get();
        if ($local->isNotEmpty()) {
            $user = $local->first();
            if ($local->count() !== 1 || $user->google_id !== null || $this->emailAddress($user->email) !== $email) {
                return $this->problem(self::CONFLICT);
            }

            $request->session()->put(self::PENDING, [
                'user' => (string) $user->getKey(),
                'binding' => IdentityGuard::binding($request, $user),
                'google' => $google,
                'email' => $email,
                'authoritative' => $authoritative,
                'ref' => Str::random(32),
                'until' => now()->addMinutes(5)->timestamp,
            ]);

            return redirect()->route('login')->withInput(['email' => $email]);
        }

        $user = new User;
        $user->name = Str::substr(trim((string) $profile->getName()) ?: 'Pengguna HRZPLAY', 0, 120);
        $user->email = $email;
        $user->local_password_set = false;
        $user->password = Hash::make(Str::random(64));
        $user->role = 'customer';
        $user->email_verified_at = $authoritative ? now() : null;
        $user->google_id = $google;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            return $this->problem(self::CONFLICT);
        }

        return $this->signIn($request, $user);
    }

    private function signIn(Request $request, User $user): RedirectResponse
    {
        $request->session()->forget(self::PENDING);
        Auth::login($user);
        $request->session()->regenerate();
        SessionRegistry::admit($request, $user, SecurityEvent::Login);

        return $this->redirectByRole($user);
    }

    private function redirectByRole(User $user): RedirectResponse
    {
        return redirect()->route($user->role === 'admin' ? 'admin.dashboard' : 'account.index');
    }

    private function problem(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('error', $message);
    }

    public function logout(Request $request): RedirectResponse
    {
        abort_unless($request->isMethod('post'), 405);
        SessionRegistry::leave($request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Kamu sudah keluar dari HRZPLAY.');
    }
}
