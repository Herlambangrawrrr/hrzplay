<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Developer\DashboardController;
use App\Http\Controllers\Developer\ApiKeyController;
use App\Http\Middleware\EnsureDeveloperConsoleAvailable;

Route::prefix('developers')
    ->name('developer.')
    ->middleware([
        'auth',
        EnsureDeveloperConsoleAvailable::class,
    ])
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Developer Overview
        |--------------------------------------------------------------------------
        */

        Route::get('/', [DashboardController::class, 'index'])
            ->name('overview');

        /*
        |--------------------------------------------------------------------------
        | API Key Management
        |--------------------------------------------------------------------------
        */

        Route::view('/api-keys', 'developer.api-keys.index')->name('api-keys.page');

        Route::get('/api-keys/data', [ApiKeyController::class, 'index'])
            ->middleware('throttle:60,1,hrz-key-list')
            ->name('api-keys.index');

        Route::post('/api-keys', [ApiKeyController::class, 'store'])
            ->middleware('throttle:5,1,hrz-key-create')
            ->name('api-keys.store');

        Route::patch(
            '/api-keys/{id}/revoke',
            [ApiKeyController::class, 'revoke']
        )
            ->whereNumber('id')
            ->middleware('throttle:10,1,hrz-key-revoke')
            ->name('api-keys.revoke');
    });
