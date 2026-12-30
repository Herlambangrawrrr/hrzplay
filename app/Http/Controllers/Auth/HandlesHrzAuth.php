<?php

namespace App\Http\Controllers\Auth;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

trait HandlesHrzAuth
{
    // Both sign-in and profile linking apply the same identity policy after Socialite checks state.
    private function googleIdentity(object $profile): ?array
    {
        $google = (string) $profile->getId();
        $email = $this->emailAddress($profile->getEmail());
        $raw = $profile->getRaw();
        $verified = filter_var($raw['email_verified'] ?? $raw['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (!$verified || trim($google) === '' || strlen($google) > 255 ||
            Validator::make(['email' => $email], ['email' => $this->emailRules()])->fails()) {
            return null;
        }

        $authoritative = str_ends_with($email, '@gmail.com') ||
            (is_string($raw['hd'] ?? null) && trim($raw['hd']) !== '');

        return [$google, $email, $authoritative];
    }

    private function emailAddress(mixed $raw): string
    {
        return is_string($raw) ? Str::lower(trim($raw)) : '';
    }

    private function emailRules(): array
    {
        return ['bail', 'required', 'string', 'max:255', 'email'];
    }

    private function passwordRules(): array
    {
        return ['bail', 'required', 'string', 'min:8', 'max:255', function (string $field, string $value, Closure $fail) {
            // bcrypt membatasi panjang dalam byte, termasuk karakter multibyte.
            if (config('hashing.driver') === 'bcrypt') {
                $limit = min(72, (int) (config('hashing.bcrypt.limit') ?: 72));
                if (strlen($value) > $limit) {
                    $fail("Gunakan kata sandi maksimal {$limit} byte. Emoji bisa memakai beberapa byte.");
                }
            }
            if (str_contains($value, "\0")) {
                $fail('Kata sandi mengandung karakter yang tidak didukung.');
            }
        }];
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Isi nama lengkapmu.',
            'name.string' => 'Masukkan nama yang valid.',
            'name.max' => 'Nama maksimal 120 karakter.',
            'email.required' => 'Isi alamat emailmu.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'password.required' => 'Isi kata sandimu.',
            'password.string' => 'Kata sandi harus berupa teks.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.max' => 'Kata sandi terlalu panjang.',
            'password_confirmation.required' => 'Ulangi kata sandimu.',
            'password_confirmation.string' => 'Ulangi kata sandimu.',
            'password_confirmation.same' => 'Kedua kata sandi belum sama.',
        ];
    }

    private function limitKey(string $action, string $identifier): string
    {
        return 'hrz:auth:'.$action.':'.hash('sha256', $identifier);
    }

    // Hitung permintaan sebelum melakukan kueri, hashing, atau pengiriman email.
    private function overLimit(string $action, string $identifier, int $max, int $seconds = 60): bool
    {
        $key = $this->limitKey($action, $identifier);
        if (RateLimiter::tooManyAttempts($key, $max)) {
            return true;
        }

        return RateLimiter::hit($key, $seconds) > $max;
    }

    private function formData(Request $request): array
    {
        return [
            'email' => $this->emailAddress($request->input('email')),
            'password' => $request->input('password'),
            'password_confirmation' => $request->input('password_confirmation'),
        ];
    }
}
