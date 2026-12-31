<?php

namespace App\Services\Account;

use App\Mail\ProfileIdentityMail;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

final class ProfileEmail
{
    private const ATTEMPTS = 5;

    public static function available(): bool
    {
        $mailer = config('mail.default');

        return in_array(config("mail.mailers.$mailer.transport"), [
            'smtp', 'sendmail', 'ses', 'ses-v2', 'mailgun', 'postmark', 'resend',
        ], true);
    }

    public function pending(Request $request): bool
    {
        $user = $request->user('web');

        return DB::table('profile_email_changes')->where('user_id', $user->getKey())
            ->where('binding', IdentityGuard::binding($request, $user))
            ->where('expires_at', '>', now())->exists();
    }

    public function cancel(Request $request): void
    {
        $user = $request->user('web');
        DB::table('profile_email_changes')->where('user_id', $user->getKey())
            ->where('binding', IdentityGuard::binding($request, $user))->delete();
    }

    private function digest(string $binding, string $cipher, string $code): string
    {
        return hash_hmac('sha256', "profile-email|$binding|$cipher|$code", config('app.key'));
    }

    public function issue(Request $request, string $email): bool
    {
        if (!self::available()) {
            return false;
        }
        $user = $request->user('web');
        $binding = IdentityGuard::binding($request, $user);
        $code = (string) random_int(10000000, 99999999);
        $cipher = Crypt::encryptString($email);
        $digest = $this->digest($binding, $cipher, $code);

        DB::transaction(function () use ($request, $binding, $cipher, $digest) {
            $owner = IdentityGuard::lock($request);
            DB::table('profile_email_changes')->updateOrInsert(['user_id' => $owner->getKey()], [
                'binding' => $binding, 'destination' => $cipher, 'code_digest' => $digest,
                'attempts' => 0, 'expires_at' => now()->addMinutes(10),
            ]);
        }, 3);

        // Do not disclose whether the destination is registered. Check ownership only after proof.
        if (!$this->send($email, $code)) {
            DB::table('profile_email_changes')->where('user_id', $user->getKey())
                ->where('code_digest', $digest)->delete();

            return false;
        }

        return true;
    }

    public function confirm(Request $request, string $code): ?string
    {
        $previous = $request->user('web')->email;
        try {
            $result = DB::transaction(function () use ($request, $code) {
                $owner = IdentityGuard::lock($request);
                $query = DB::table('profile_email_changes')->where('user_id', $owner->getKey());
                $pending = (clone $query)->lockForUpdate()->first();
                $binding = IdentityGuard::binding($request, $owner);
                if (!$pending || !hash_equals($pending->binding, $binding)) {
                    return null;
                }
                if ($pending->expires_at <= now()->toDateTimeString() || $pending->attempts >= self::ATTEMPTS) {
                    $query->delete();
                    return null;
                }
                if (!hash_equals($pending->code_digest, $this->digest($binding, $pending->destination, $code))) {
                    if ($pending->attempts + 1 >= self::ATTEMPTS) {
                        $query->delete();
                    } else {
                        $query->increment('attempts');
                    }
                    return null;
                }

                $target = Crypt::decryptString($pending->destination);
                $changed = Str::lower(trim($owner->email)) !== $target;
                $query->delete();
                if (($changed && $owner->google_id !== null) || User::where('id', '<>', $owner->id)
                    ->whereRaw('LOWER(email) = ?', [$target])->exists()) {
                    return null;
                }
                if ($changed) {
                    $broker = config('auth.defaults.passwords');
                    DB::table(config("auth.passwords.$broker.table"))
                        ->whereIn('email', array_unique([$owner->email, Str::lower($owner->email), $target]))->delete();
                    $owner->email = $target;
                }
                $owner->email_verified_at = now();
                IdentityGuard::persist($owner, $changed ? SecurityEvent::EmailChanged : SecurityEvent::EmailVerified, $request);

                return $changed ? 'changed' : 'verified';
            }, 3);
        } catch (UniqueConstraintViolationException) {
            // A concurrent sign-up may win the unique users.email index.
            return null;
        }

        if ($result !== null) {
            IdentityGuard::rotate($request);
            if ($result === 'changed' && !$this->send($previous, null)) {
                return 'notice_failed';
            }
        }

        return $result;
    }

    private function send(string $address, ?string $code): bool
    {
        if (!self::available()) {
            return false;
        }
        try {
            Mail::to($address)->send(new ProfileIdentityMail($code));

            return true;
        } catch (Throwable) {
            Log::warning('HRZPLAY profile mail delivery failed.', ['notice' => $code === null]);

            return false;
        }
    }
}
