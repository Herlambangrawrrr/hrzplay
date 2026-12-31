<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([
            'hrz-security-write' => [5, 20],
            'hrz-security-mail' => [3, 10],
            'hrz-profile-google' => [6, 24],
            'hrz-profile-email' => [3, 10],
            'hrz-profile-code' => [10, 35],
            'hrz-profile-name' => [10, 35],
            'hrz-mlbb-lookup' => [12, 36],
            'hrz-roblox-profile' => [15, 45],
            'hrz-saved-store' => [15, 45],
            'hrz-saved-update' => [30, 90],
            'hrz-saved-delete' => [15, 45],
        ] as $name => [$personal, $shared]) {
            RateLimiter::for($name, static function (Request $request) use ($personal, $shared) {
                $ip = (string) $request->ip();
                $user = $request->user();
                return [
                    Limit::perMinute($personal)->by($user
                        ? 'customer:'.$user->getAuthIdentifier()
                        : 'guest-ip:'.$ip),
                    Limit::perMinute($shared)->by('shared-ip:'.$ip),
                ];
            });
        }
    }
}
