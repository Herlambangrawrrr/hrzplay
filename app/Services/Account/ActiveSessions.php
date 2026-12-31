<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ActiveSessions
{
    private static function reference(string $fingerprint): string
    {
        return hash_hmac('sha256', 'revoke:'.$fingerprint, config('app.key'));
    }

    private static function devices(User $user, string $except): iterable
    {
        $cutoff = SessionRegistry::cutoff();
        $grants = DB::table('customer_session_grants')->where('user_id', $user->getKey())
            ->where('last_seen', '>', $cutoff)->pluck('fingerprint')->flip();
        $sessions = DB::table(config('session.table'))->where('user_id', $user->getKey())
            ->where('last_activity', '>', $cutoff)->where('id', '<>', $except)
            ->orderByDesc('last_activity')->get(['id', 'user_agent', 'ip_address', 'last_activity']);
        foreach ($sessions as $row) {
            $fingerprint = SessionRegistry::fingerprint($row->id);
            if ($grants->has($fingerprint)) {
                yield $fingerprint => $row;
            }
        }
    }

    public static function listing(Request $request): array
    {
        $result = [self::describe($request->userAgent(), $request->ip(), now()->timestamp)];
        if (SessionRegistry::enabled()) {
            foreach (self::devices($request->user('web'), $request->session()->getId()) as $key => $row) {
                $result[] = self::describe($row->user_agent, $row->ip_address, $row->last_activity, self::reference($key));
            }
        }

        return $result;
    }

    private static function describe(?string $agent, ?string $ip, int $time, ?string $ref = null): array
    {
        $ua = strtolower(substr((string) $agent, 0, 512));
        $os = match (true) {
            str_contains($ua, 'android') => 'Android',
            str_contains($ua, 'ipad'), str_contains($ua, 'iphone') => 'iOS',
            str_contains($ua, 'windows') => 'Windows',
            str_contains($ua, 'macintosh') => 'macOS',
            str_contains($ua, 'linux') => 'Linux',
            default => null,
        };
        $browser = match (true) {
            str_contains($ua, 'edg') => 'Edge',
            str_contains($ua, 'opr/') => 'Opera',
            str_contains($ua, 'firefox/'), str_contains($ua, 'fxios/') => 'Firefox',
            str_contains($ua, 'chrome/'), str_contains($ua, 'crios/') => 'Chrome',
            str_contains($ua, 'safari/') => 'Safari',
            default => 'Browser',
        };
        $category = match (true) {
            str_contains($ua, 'ipad'), str_contains($ua, 'tablet') => ['Tablet', 'Tablet'],
            in_array($os, ['Android', 'iOS'], true) => ['Ponsel', 'Phone'],
            $os !== null => ['Komputer', 'Computer'],
            default => ['Perangkat', 'Device'],
        };
        $masked = null;
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $masked = implode('.', array_slice(explode('.', $ip), 0, 2)).'.×.×';
        } elseif (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $masked = implode(':', str_split(substr(bin2hex(inet_pton($ip)), 0, 8), 4)).':…';
        }

        return compact('browser', 'os', 'category', 'masked', 'time', 'ref');
    }

    public static function revoke(Request $request, string $target): bool
    {
        $action = 'revoke:'.$target;
        if (!SessionRegistry::enabled() || !IdentityGuard::fresh($request, $action)
            || !IdentityGuard::password($request)) {
            return false;
        }
        $changed = DB::transaction(function () use ($request, $target, $action) {
            $owner = IdentityGuard::lock($request);
            if (!IdentityGuard::fresh($request, $action)) {
                return false;
            }
            $current = $request->session()->getId();
            $grants = DB::table('customer_session_grants')->where('user_id', $owner->getKey());
            $sessions = DB::table(config('session.table'))->where('user_id', $owner->getKey())->where('id', '<>', $current);
            if ($target === 'others') {
                $grants->where('fingerprint', '<>', SessionRegistry::fingerprint($current))->delete();
                $sessions->delete();
                $event = SecurityEvent::OthersRevoked;
            } else {
                $selected = null;
                foreach (self::devices($owner, $current) as $key => $device) {
                    if (hash_equals(self::reference($key), $target)) {
                        $selected = $device;
                        break;
                    }
                }
                if (!$selected || $grants->where('fingerprint', $key)->delete() !== 1) {
                    return false;
                }
                $sessions->where('id', $selected->id)->delete();
                $event = SecurityEvent::Revoked;
            }

            // Laravel has one remember token per account. Leave unrelated live grants intact.
            IdentityGuard::invalidateProofs($owner);
            $event->record($owner);

            return true;
        }, 3);
        if ($changed) {
            $request->user('web')->refresh();
            IdentityGuard::forgetProofs($request);
            $request->session()->regenerateToken();
        }

        return $changed;
    }
}
