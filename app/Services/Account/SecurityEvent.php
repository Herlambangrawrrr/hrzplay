<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Support\Facades\DB;

enum SecurityEvent: string
{
    case Login = 'login';
    case Remembered = 'remembered';
    case Logout = 'logout';
    case PasswordSet = 'password_set';
    case PasswordChanged = 'password_changed';
    case PasswordReset = 'password_reset';
    case EmailVerified = 'email_verified';
    case EmailChanged = 'email_changed';
    case GoogleLinked = 'google_linked';
    case GoogleUnlinked = 'google_unlinked';
    case Revoked = 'revoked';
    case OthersRevoked = 'others_revoked';

    public function record(User $user): void
    {
        if ($user->role === 'customer') {
            DB::table('account_security_events')->insert([
                'user_id' => $user->getKey(), 'kind' => $this->value, 'occurred_at' => now()->timestamp,
            ]);
        }
    }

    public function labels(): array
    {
        return match ($this) {
            self::Login => ['Berhasil masuk', 'Signed in'],
            self::Remembered => ['Masuk otomatis', 'Signed in automatically'],
            self::Logout => ['Keluar dari akun', 'Signed out'],
            self::PasswordSet => ['Kata sandi dibuat', 'Password created'],
            self::PasswordChanged => ['Kata sandi diubah', 'Password changed'],
            self::PasswordReset => ['Kata sandi diatur ulang', 'Password reset'],
            self::EmailVerified => ['Email diverifikasi', 'Email verified'],
            self::EmailChanged => ['Email diubah', 'Email changed'],
            self::GoogleLinked => ['Google dihubungkan', 'Google connected'],
            self::GoogleUnlinked => ['Google dilepas', 'Google disconnected'],
            self::Revoked => ['Satu sesi dicabut', 'One session revoked'],
            self::OthersRevoked => ['Semua sesi lain dicabut', 'Other sessions revoked'],
        };
    }
}
