<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class IdentityGuard
{
    public static function password(Request $request): bool
    {
        $password = $request->post('current_password');

        return is_string($password) && $password !== '' && strlen($password) <= 4096
            && !str_contains($password, "\0")
            && Hash::check($password, $request->user('web')->getAuthPassword());
    }

    // A change to the session, password, email, persistent login or Google identity invalidates prior proofs.
    public static function binding(Request $request, User $user): string
    {
        return hash_hmac('sha256', json_encode([
            'profile-v1', $request->session()->getId(), $user->getAuthIdentifier(), $user->email,
            $user->getAuthPassword(), $user->google_id, $user->getRememberToken(),
        ], JSON_THROW_ON_ERROR), config('app.key'));
    }

    // Within a transaction, lock the owner before any pending change record.
    public static function lock(Request $request): User
    {
        $actor = $request->user('web');
        $owner = User::whereKey($actor->getKey())->where('role', 'customer')->lockForUpdate()->firstOrFail();
        abort_unless(hash_equals(self::binding($request, $actor), self::binding($request, $owner)), 409);

        return $owner;
    }

    public static function persist(User $owner): void
    {
        $owner->setRememberToken(Str::random(60));
        $owner->saveOrFail();
        DB::table('profile_email_changes')->where('user_id', $owner->getKey())->delete();
        if (config('session.driver') === 'database') {
            // Only touch owner sessions on the connection covered by this transaction.
            $connection = config('session.connection') ?: DB::getDefaultConnection();
            abort_unless($connection === DB::getDefaultConnection(), 503);
            DB::table(config('session.table', 'sessions'))->where('user_id', $owner->getKey())->delete();
        }
    }

    public static function rotate(Request $request): void
    {
        $request->user('web')->refresh();
        $request->session()->forget(['hrz.google_link', 'hrz.profile_google', 'state', 'auth.password_confirmed_at']);
        $request->session()->regenerate(true);
        Cookie::queue(Cookie::forget(Auth::guard('web')->getRecallerName()));
    }
}
