<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Only a login or completed credential rotation can create a grant.
 * A normal session save (including a late writer) cannot recreate it.
 */
final class SessionRegistry
{
    public static function enabled(): bool
    {
        if (PHP_SAPI === 'cli' && config('app.env') === 'testing' && config('session.driver') === 'array'
            && DB::connection()->getDriverName() === 'sqlite' && DB::connection()->getDatabaseName() === ':memory:') {
            return false;
        }
        $connection = config('session.connection') ?: DB::getDefaultConnection();
        abort_unless(config('session.driver') === 'database' && $connection === DB::getDefaultConnection(), 503);

        return true;
    }

    public static function fingerprint(string $id): string
    {
        return hash_hmac('sha256', 'customer-session:'.$id, config('app.key'));
    }

    public static function cutoff(): int
    {
        return now()->subMinutes((int) config('session.lifetime'))->timestamp;
    }

    public static function admit(Request $request, User $snapshot, ?SecurityEvent $event = null): void
    {
        if ($snapshot->role !== 'customer') {
            return;
        }
        DB::transaction(function () use ($request, $snapshot, $event) {
            $owner = User::whereKey($snapshot->getKey())->where('role', 'customer')->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals(IdentityGuard::binding($request, $snapshot),
                IdentityGuard::binding($request, $owner)), 409);
            if (self::enabled()) {
                DB::table('customer_session_grants')->insert([
                    'fingerprint' => self::fingerprint($request->session()->getId()),
                    'user_id' => $owner->getKey(),
                    'last_seen' => now()->timestamp,
                ]);
            }
            $event?->record($owner);
        }, 3);
        if (self::enabled()) {
            $request->attributes->set('hrz.grant_checked', true);
        }
    }

    public static function valid(Request $request, User $owner, bool $touch = false): bool
    {
        $grant = DB::table('customer_session_grants')->where('user_id', $owner->getKey())
            ->where('fingerprint', self::fingerprint($request->session()->getId()))
            ->where('last_seen', '>', self::cutoff());
        if (!$grant->exists()) {
            return false;
        }
        if ($touch) {
            $grant->where('last_seen', '<', now()->timestamp)->update(['last_seen' => now()->timestamp]);
        }

        return true;
    }

    // Invoice recovery rotates the ID even when a customer is already signed in.
    // Transfer only a live grant under the owner lock. A revoked grant is never inserted.
    public static function rotateForRecovery(Request $request): bool
    {
        if ($request->user('web')?->role !== 'customer' || !self::enabled()) {
            return $request->session()->regenerate(true);
        }

        return DB::transaction(function () use ($request) {
            $owner = IdentityGuard::lock($request);
            $old = self::fingerprint($request->session()->getId());
            abort_unless($request->session()->regenerate(true), 409);
            $changed = DB::table('customer_session_grants')->where('user_id', $owner->getKey())
                ->where('fingerprint', $old)->where('last_seen', '>', self::cutoff())
                ->update(['fingerprint' => self::fingerprint($request->session()->getId())]);
            abort_unless($changed === 1, 409);

            return true;
        });
    }

    public static function leave(Request $request): void
    {
        $user = $request->user('web');
        if ($user->role === 'customer') {
            DB::transaction(function () use ($request, $user) {
                $count = DB::table('customer_session_grants')->where('user_id', $user->getKey())
                    ->where('fingerprint', self::fingerprint($request->session()->getId()))->delete();
                if ($count || !self::enabled()) {
                    SecurityEvent::Logout->record($user);
                }
            });
        }
    }
}
