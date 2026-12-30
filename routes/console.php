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
