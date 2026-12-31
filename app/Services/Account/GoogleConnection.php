<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class GoogleConnection
{
    public const KEY = 'hrz.profile_google';

    public static function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    public static function stage(Request $request, string $action, array $details = []): void
    {
        $request->session()->put(self::KEY, [
            'action' => $action,
            'binding' => IdentityGuard::binding($request, $request->user('web')),
            'ref' => Str::random(40),
            'expires' => now()->addMinutes(5)->timestamp,
        ] + $details);
    }

    public static function pending(Request $request): ?array
    {
        $item = $request->session()->get(self::KEY);
        if (!is_array($item) || $item['expires'] <= now()->timestamp
            || !hash_equals($item['binding'], IdentityGuard::binding($request, $request->user('web')))) {
            return null;
        }

        return ['action' => $item['action'], 'ref' => $item['ref']];
    }

    // Called only after an explicit opt-in and a successful local login.
    public static function linkAtLogin(Request $request, array $pending): bool
    {
        try {
            $saved = DB::transaction(function () use ($request, $pending) {
                $owner = IdentityGuard::lock($request);
                if ((string) $owner->getKey() !== $pending['user'] || $owner->google_id !== null
                    || $pending['until'] <= now()->timestamp || Str::lower(trim($owner->email)) !== $pending['email']
                    || User::where('google_id', $pending['google'])->exists()) {
                    return false;
                }
                $owner->google_id = $pending['google'];
                $owner->local_password_set = true;
                if ($pending['authoritative'] && !$owner->email_verified_at) {
                    $owner->email_verified_at = now();
                }
                IdentityGuard::persist($owner, SecurityEvent::GoogleLinked, $request);

                return true;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return false;
        }
        if ($saved) {
            IdentityGuard::rotate($request);
        }

        return $saved;
    }

    public static function complete(Request $request): bool
    {
        $pending = self::pending($request);
        $ref = $request->post('confirmation');
        if (!$pending || !is_string($ref) || !hash_equals($pending['ref'], $ref)
            || !in_array($pending['action'], ['connect', 'disconnect'], true)) {
            return false;
        }

        $stage = $request->session()->pull(self::KEY);
        if ($stage['action'] === 'connect' && !IdentityGuard::password($request)) {
            return false;
        }

        try {
            $saved = DB::transaction(function () use ($request, $stage) {
                $user = IdentityGuard::lock($request);
                if ($stage['expires'] <= now()->timestamp
                    || !hash_equals($stage['binding'], IdentityGuard::binding($request, $user))) {
                    return false;
                }
                if ($stage['action'] === 'disconnect') {
                    // The short-lived stage can only be issued after checking a real local password.
                    if ($user->google_id === null) {
                        return false;
                    }
                    $user->google_id = null;
                } else {
                    if ($user->google_id !== null || User::where('google_id', $stage['subject'])->exists()) {
                        return false;
                    }
                    $user->google_id = $stage['subject'];
                    if ($stage['authoritative'] && !$user->email_verified_at) {
                        $user->email_verified_at = now();
                    }
                }
                $user->local_password_set = true;
                IdentityGuard::persist($user, $user->google_id === null
                    ? SecurityEvent::GoogleUnlinked : SecurityEvent::GoogleLinked, $request);

                return true;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        if ($saved) {
            IdentityGuard::rotate($request);
        }

        return $saved;
    }
}
