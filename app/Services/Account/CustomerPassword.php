<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class CustomerPassword
{
    public static function change(Request $request, string $password): bool
    {
        if (!IdentityGuard::fresh($request, 'password') || !IdentityGuard::password($request)) {
            return false;
        }
        $changed = DB::transaction(function () use ($request, $password) {
            $user = IdentityGuard::lock($request);
            if (!IdentityGuard::fresh($request, 'password') || Hash::check($password, $user->password)) {
                return false;
            }
            self::write($user, $password, $request);

            return true;
        }, 3);
        if ($changed) {
            IdentityGuard::rotate($request);
        }

        return $changed;
    }

    // Both callers hold the owner lock and have verified a password or a broker token.
    public static function write(User $user, string $password, ?Request $request = null): void
    {
        $event = $request ? SecurityEvent::PasswordChanged : SecurityEvent::PasswordReset;
        if ($user->local_password_set === false) {
            $event = SecurityEvent::PasswordSet;
        }
        $user->password = Hash::make($password);
        $user->local_password_set = true;
        IdentityGuard::persist($user, $event, $request);
    }
}
