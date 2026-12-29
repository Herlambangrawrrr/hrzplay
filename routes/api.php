<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Api\V1\RobloxApiController;
use App\Http\Middleware\VerifyHrzApiKey;
use App\Http\Middleware\HrzApiRateLimit;
use App\Http\Middleware\LogHrzApiRequest;

Route::post('/midtrans/notification', [
    PaymentController::class,
    'notification'
])->name('midtrans.notification');


/*
|--------------------------------------------------------------------------
| HRZPLAY Developer API v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')
    ->middleware([
        'throttle:120,1',
        VerifyHrzApiKey::class,
        LogHrzApiRequest::class,
        HrzApiRateLimit::class,
    ])
    ->group(function () {

        Route::post(
            '/roblox/lookup',
            [RobloxApiController::class, 'lookup']
        )->name('api.v1.roblox.lookup');

    });
