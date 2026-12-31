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
        $user = $request->user('web');

        return $user?->role === 'customer' && $user->local_password_set !== false
            && is_string($password) && $password !== '' && strlen($password) <= 4096
            && !str_contains($password, "\0") && Hash::check($password, $user->getAuthPassword());
    }

    public static function binding(Request $request, User $user): string
    {
        return hash_hmac('sha256', json_encode([
            'profile-v1', $request->session()->getId(), $user->getAuthIdentifier(), $user->email,
            $user->getAuthPassword(), $user->google_id, $user->getRememberToken(),
        ], JSON_THROW_ON_ERROR), config('app.key'));
    }

    // A form signature is never a substitute for the current password.
    // A successful write changes the binding, consuming every outstanding form.
    public static function form(Request $request, string $action, ?int $until = null): string
    {
        $until ??= now()->addMinutes(10)->timestamp;
        $binding = self::binding($request, $request->user('web'));

        return $until.'.'.hash_hmac('sha256', "form|$action|$until", $binding);
    }

    public static function fresh(Request $request, string $action): bool
    {
        $proof = $request->post('proof');
        if (!is_string($proof) || !preg_match('/\A([0-9]{10})\.[0-9a-f]{64}\z/', $proof, $parts)) {
            return false;
        }
        $until = (int) $parts[1];

        return $until > now()->timestamp && hash_equals(self::form($request, $action, $until), $proof);
    }

    public static function lock(Request $request): User
    {
        $actor = $request->user('web');
        $owner = User::whereKey($actor->getKey())->where('role', 'customer')->lockForUpdate()->firstOrFail();
        abort_unless(hash_equals(self::binding($request, $actor), self::binding($request, $owner)), 409);
        if ($request->attributes->get('hrz.grant_checked')) {
            abort_unless(SessionRegistry::valid($request, $owner), 409);
        }

        return $owner;
    }

    public static function invalidateProofs(User $owner): void
    {
        $owner->setRememberToken(Str::random(60));
        $owner->saveOrFail();
        DB::table('profile_email_changes')->where('user_id', $owner->getKey())->delete();
    }

    // Called with the owner locked. Reset requests have no authenticated session to retain.
    public static function persist(User $owner, SecurityEvent $event, ?Request $request = null): void
    {
        self::invalidateProofs($owner);
        $broker = config('auth.defaults.passwords');
        abort_unless((config("auth.passwords.$broker.connection") ?: DB::getDefaultConnection())
            === DB::getDefaultConnection(), 503);
        DB::table(config("auth.passwords.$broker.table"))->whereIn('email', [$owner->email, Str::lower($owner->email)])->delete();
        DB::table('customer_session_grants')->where('user_id', $owner->getKey())->delete();
        if (SessionRegistry::enabled()) {
            DB::table(config('session.table'))->where('user_id', $owner->getKey())->delete();
        }
        $event->record($owner);
        $request?->attributes->set('hrz.rotating_owner', clone $owner);
    }

    public static function forgetProofs(Request $request): void
    {
        $request->session()->forget(['hrz.google_link', 'hrz.profile_google', 'state', 'auth.password_confirmed_at']);
        Cookie::queue(Cookie::forget(Auth::guard('web')->getRecallerName()));
    }

    public static function rotate(Request $request): void
    {
        $snapshot = $request->attributes->get('hrz.rotating_owner');
        $request->attributes->remove('hrz.rotating_owner');
        abort_unless($snapshot instanceof User && $snapshot->is($request->user('web')), 409);
        self::forgetProofs($request);
        $request->session()->regenerate(true);
        SessionRegistry::admit($request, $snapshot);
        $request->user('web')->refresh();
        $request->session()->put('password_hash_web', Auth::guard('web')->hashPasswordForCookie($snapshot->getAuthPassword()));
    }
}
