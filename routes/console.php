<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::call(static function () {
    \Illuminate\Support\Facades\DB::table('profile_email_changes')
        ->where('expires_at', '<=', now())->delete();
})->name('hrz-profile-expired-email')->hourly();

\Illuminate\Support\Facades\Schedule::call(static function () {
    \Illuminate\Support\Facades\DB::table('customer_session_grants')
        ->where('last_seen', '<=', \App\Services\Account\SessionRegistry::cutoff())->delete();
    \Illuminate\Support\Facades\DB::table('account_security_events')
        ->where('occurred_at', '<', now()->subDays(90)->timestamp)->delete();
})->name('hrz-security-retention')->daily();

Artisan::command('hrz:security-config {--production : Check HTTPS deployment prerequisites}', function () {
    $checks = [
        'Database sessions on the primary connection' => config('session.driver') === 'database'
            && (config('session.connection') ?: config('database.default')) === config('database.default'),
        'Session lifetime' => (int) config('session.lifetime') > 0,
        'HTTP-only cookies' => (bool) config('session.http_only'),
        'SameSite=Lax for Google callback' => config('session.same_site') === 'lax',
        'Session lottery enabled' => (int) config('session.lottery.0') > 0,
    ];
    if ($this->option('production')) {
        $checks += [
            'Production environment' => app()->environment('production'),
            'Debug disabled' => !config('app.debug'),
            'HTTPS configured' => parse_url(config('app.url'), PHP_URL_SCHEME) === 'https',
            'Secure session cookies' => config('session.secure') === true,
            'Encrypted session payload' => config('session.encrypt') === true,
            'Persistent rate limiter' => !in_array(config('cache.limiter') ?: config('cache.default'), ['array', 'null'], true),
        ];
    }
    foreach ($checks as $name => $ok) {
        $this->line(($ok ? 'PASS ' : 'CHECK ').$name);
    }

    return in_array(false, $checks, true) ? 1 : 0;
})->purpose('Inspect session settings without displaying secrets or changing configuration');
