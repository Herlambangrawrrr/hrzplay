<?php

namespace App\Providers;

use App\Http\Middleware\HrzRobloxRouting;
use App\Roblox\Gateway;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ServiceProvider;

final class HrzRobloxServiceProvider extends ServiceProvider
{
    public function boot(Kernel $kernel): void
    {
        $on = config('hrz_roblox.enabled') === true && (config('hrz_roblox.mode') === 'sandbox'
            || (config('hrz_roblox.mode') === 'production' && (new Gateway)->ready()
                && count(config('hrz_roblox.live_amounts')) > 0));
        config(['games.availability.roblox' => $on]);
        $kernel->appendMiddlewareToGroup('web', HrzRobloxRouting::class);
        $this->loadRoutesFrom(base_path('routes/hrz-roblox.php'));
    }
}
