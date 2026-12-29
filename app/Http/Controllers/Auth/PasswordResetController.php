<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class PasswordResetController extends Controller
{
    use HandlesHrzAuth;

    private const RECEIVED = 'Jika email itu terdaftar, tautan akan dikirim ke kotak masukmu. Periksa juga folder spam.';

    private const INVALID = 'Tautan tidak valid, sudah dipakai, atau kedaluwarsa. Minta tautan baru.';

    private const SLOW_DOWN = 'Terlalu banyak permintaan. Coba lagi dalam satu menit.';

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->isMethod('post'), 405);
        if ($this->overLimit('mail-ip', (string) $request->ip(), 10)) {
            return $this->retry('', self::SLOW_DOWN);
        }

        $email = $this->emailAddress($request->input('email'));
        $validator = Validator::make(['email' => $email], ['email' => $this->emailRules()], $this->messages());
        if ($validator->fails()) {
            return $this->retry(Str::substr($email, 0, 255), $validator->errors()->first('email'));
        }

        if (! $this->overLimit('mail-address', $email, 3, 600)) {
            try {
                Password::sendResetLink(['email' => $email]);
            } catch (Throwable $exception) {
                // Respons sama untuk semua alamat. Jangan catat URL reset atau token SMTP.
                Log::error('HRZPLAY gagal memproses email pemulihan.', ['type' => $exception::class]);
            }
        }

        return redirect()->route('password.request')->withInput(['email' => $email])
            ->with('status', self::RECEIVED);
    }

    public function edit(Request $request, string $token): Response|RedirectResponse
    {
        $email = $this->emailAddress($request->query('email'));
        if ($this->overLimit('reset-view', (string) $request->ip(), 30)) {
            return $this->retry('', self::SLOW_DOWN);
        }

        if (! $this->validParameters($email, $token)) {
            return $this->retry('');
        }

        $user = User::where('email', $email)->first();
        if (! $user || ! Password::broker()->tokenExists($user, $token)) {
            return $this->retry($email);
        }

        return response()->view('auth.reset-password', compact('token', 'email'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->isMethod('post'), 405);
        if ($this->overLimit('reset-save', (string) $request->ip(), 10)) {
            return $this->retry('', self::SLOW_DOWN);
        }

        $data = $this->formData($request);
        $email = $data['email'];
        $token = $request->input('token');
        if (! $this->validParameters($email, $token)) {
            return $this->retry('');
        }

        $validator = Validator::make($data, [
            'password' => $this->passwordRules(),
            'password_confirmation' => ['bail', 'required', 'string', 'same:password'],
        ], $this->messages());
        if ($validator->fails()) {
            return redirect()->route('password.reset', compact('token', 'email'))->withErrors($validator);
        }

        // Serialisasi proses untuk pemilik email yang sama pada database dengan row lock.
        $updated = null;
        $status = (new User)->getConnection()->transaction(function () use ($email, $token, $data, &$updated) {
            User::where('email', $email)->lockForUpdate()->first();

            return Password::reset($data + ['token' => $token], function (User $user, string $password) use (&$updated) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->saveOrFail();

                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                        ->where('user_id', $user->getAuthIdentifier())->delete();
                }

                $updated = $user;
            });
        }, 2);

        if ($status !== Password::PASSWORD_RESET || ! $updated) {
            return $this->retry($email);
        }

        event(new PasswordReset($updated));
        $request->session()->forget('hrz.google_link');

        return redirect()->route('login')->withInput(['email' => $email])
            ->with('status', 'Kata sandi berhasil diperbarui. Masuk dengan kata sandi barumu.');
    }

    private function validParameters(string $email, mixed $token): bool
    {
        return is_string($token) && preg_match('/\A[a-zA-Z0-9_-]{1,255}\z/', $token) === 1
            && Validator::make(['email' => $email], ['email' => $this->emailRules()])->passes();
    }

    private function retry(string $email, string $message = self::INVALID): RedirectResponse
    {
        return redirect()->route('password.request')->withInput(['email' => $email])
            ->withErrors(['email' => $message])->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'private, no-store');
    }
}
