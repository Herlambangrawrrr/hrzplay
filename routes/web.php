<?php

use App\Http\Controllers\Account\SecurityController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GameController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\GuestInvoiceRecoveryController;
use App\Http\Middleware\EnsureUserIsCustomer;
use App\Http\Controllers\Account\GoogleConnectionController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\ProfileEmailController;

/*
|--------------------------------------------------------------------------
| Homepage
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])
    ->name('home');

/*
|--------------------------------------------------------------------------
| Games
|--------------------------------------------------------------------------
*/

Route::get('/games', [GameController::class, 'index'])
    ->name('games.index');

Route::get('/games/{slug}', [GameController::class, 'show'])
    ->name('games.show');

/*
|--------------------------------------------------------------------------
| Orders
|--------------------------------------------------------------------------
*/

Route::post('/games/{game:slug}/orders', [OrderController::class, 'store'])
    ->middleware([
        \App\Http\Middleware\LimitRegularCheckout::class,
        \App\Http\Middleware\RequireMlbbConfirmation::class,
    ])
    ->name('orders.store');

Route::get('/orders/{orderCode}', [OrderController::class, 'show'])
    ->name('orders.show');

Route::post('/orders/{orderCode}/payment', [PaymentController::class, 'create'])
    ->middleware('throttle:10,1')
    ->name('orders.payment.create');

Route::get('/midtrans/return', [PaymentController::class, 'finish'])
    ->name('midtrans.finish');

/*
|--------------------------------------------------------------------------
| Guest Invoice Recovery
|--------------------------------------------------------------------------
*/

Route::prefix('orders/recovery')
    ->name('orders.recovery.')
    ->group(function () {

        Route::post('/request', [
            GuestInvoiceRecoveryController::class,
            'requestCode',
        ])
            ->middleware('throttle:10,1,hrz-invoice-recovery-request:')
            ->name('request');

        Route::post('/verify', [
            GuestInvoiceRecoveryController::class,
            'verifyCode',
        ])
            ->middleware('throttle:30,1,hrz-invoice-recovery-verify:')
            ->name('verify');

    });

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::get('/login', [GoogleAuthController::class, 'show'])
    ->name('login');

Route::post('/login', [GoogleAuthController::class, 'login'])
    ->middleware('throttle:10,1,hrz-auth-login:')
    ->name('login.store');

Route::get('/register', [GoogleAuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [GoogleAuthController::class, 'register'])
    ->middleware('throttle:5,1,hrz-auth-register:')
    ->name('register.store');

Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle'])
    ->middleware('throttle:10,1,hrz-auth-google:')
    ->name('google.redirect');

Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])
    ->name('google.callback');

Route::post('/logout', [GoogleAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Password Reset
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])
        ->name('password.request');

    Route::post('/forgot-password', [PasswordResetController::class, 'store'])
        ->middleware('throttle:5,1,hrz-auth-recovery:')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])
        ->name('password.reset');

    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:5,1,hrz-auth-reset:')
        ->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Customer Account
|--------------------------------------------------------------------------
*/

Route::prefix('account')
    ->name('account.')
    ->middleware(['auth:web', EnsureUserIsCustomer::class])
    ->group(function () {
        Route::get('/', \App\Http\Controllers\Account\OverviewController::class)
            ->name('index');
        Route::controller(SecurityController::class)->prefix('security')->group(function () {
            Route::get('/', 'show')->name('security');
            Route::put('/password', 'password')->middleware('throttle:hrz-security-write')->name('security.password');
            Route::post('/setup', 'setup')->middleware('throttle:hrz-security-mail')->name('security.setup');
            Route::delete('/sessions', 'revoke')->middleware('throttle:hrz-security-write')->name('security.revoke');
        });
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::patch('/profile', [ProfileController::class, 'update'])
            ->middleware('throttle:hrz-profile-name')->name('profile.update');
        Route::controller(ProfileEmailController::class)->prefix('profile/email')->name('profile.email.')->group(function () {
            Route::post('/request', 'issue')->middleware('throttle:hrz-profile-email')->name('issue');
            Route::post('/confirm', 'confirm')->middleware('throttle:hrz-profile-code')->name('confirm');
            Route::delete('/', 'cancel')->middleware('throttle:hrz-profile-code')->name('cancel');
        });
        Route::controller(GoogleConnectionController::class)->prefix('profile/google')->name('profile.google.')
            ->middleware('throttle:hrz-profile-google')->group(function () {
                Route::post('/start', 'start')->name('start');
                Route::post('/prepare', 'prepare')->name('prepare');
                Route::post('/confirm', 'confirm')->name('confirm');
                Route::delete('/', 'cancel')->name('cancel');
            });
        Route::get('/transactions', \App\Http\Controllers\Account\TransactionController::class)->name('transactions');
        Route::controller(\App\Http\Controllers\Account\SavedGameAccountController::class)->group(function () {
            Route::get('/game-accounts', 'index')->name('game-accounts');
            Route::post('/game-accounts', 'store')->middleware('throttle:hrz-saved-store')->name('game-accounts.store');
            Route::patch('/game-accounts/{id}', 'update')->where('id', '[1-9][0-9]{0,17}')->middleware('throttle:hrz-saved-update')->name('game-accounts.update');
            Route::delete('/game-accounts/{id}', 'destroy')->where('id', '[1-9][0-9]{0,17}')->middleware('throttle:hrz-saved-delete')->name('game-accounts.destroy');
        });
    });

/*
|--------------------------------------------------------------------------
| Public News
|--------------------------------------------------------------------------
*/

Route::get('/berita', [NewsController::class, 'index'])
    ->name('news.index');

Route::get('/berita/{news:slug}', [NewsController::class, 'show'])
    ->name('news.show');

/*
|--------------------------------------------------------------------------
| Admin Control Center
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware([
        'auth',
        \App\Http\Middleware\EnsureUserIsAdmin::class,
    ])
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        // Order Management
        Route::get('/orders', [AdminOrderController::class, 'index'])
            ->name('orders.index');

        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])
            ->name('orders.show');

        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])
            ->name('orders.status');

        Route::patch('/orders/{order}/payment', [AdminOrderController::class, 'confirmPayment'])
            ->name('orders.payment.confirm');

        /*
        |--------------------------------------------------------------------------
        | News Management
        |--------------------------------------------------------------------------
        */

        Route::get('/berita', [AdminNewsController::class, 'index'])
            ->name('news.index');

        Route::get('/berita/create', [AdminNewsController::class, 'create'])
            ->name('news.create');

        Route::post('/berita', [AdminNewsController::class, 'store'])
            ->name('news.store');

        Route::get('/berita/{news}/edit', [AdminNewsController::class, 'edit'])
            ->name('news.edit');

        Route::put('/berita/{news}', [AdminNewsController::class, 'update'])
            ->name('news.update');

        Route::delete('/berita/{news}', [AdminNewsController::class, 'destroy'])
            ->name('news.destroy');
    });

/*
|--------------------------------------------------------------------------
| Legacy Admin Login
|--------------------------------------------------------------------------
*/

Route::get('/admin/login', fn () => redirect()->route('login'))
    ->name('admin.login');

// Lookup MLBB didaftarkan di hrz-account.php.
require __DIR__.'/hrz-account.php';

require __DIR__.'/developer.php';

require __DIR__.'/documentation.php';
