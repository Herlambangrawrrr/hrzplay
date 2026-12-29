<?php

use App\Http\Controllers\HrzRobloxController as Roblox;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->prefix('hrz/roblox')->name('hrz.rbx.')->group(function () {
    Route::post('profile', [Roblox::class, 'profile'])->middleware('throttle:15,1,hrzrbx-profile')->name('profile');
    Route::post('quote', [Roblox::class, 'quote'])->middleware('throttle:12,1,hrzrbx-quote')->name('quote');
    Route::post('order', [Roblox::class, 'store'])->middleware('throttle:8,1,hrzrbx-store')->name('store');
    Route::get('orders/{ref}', [Roblox::class, 'receipt'])->name('receipt');
    Route::post('orders/{ref}/pay', [Roblox::class, 'pay'])->middleware('throttle:8,1,hrzrbx-pay')->name('pay');
    Route::post('orders/{ref}/sync', [Roblox::class, 'sync'])->middleware('throttle:12,1,hrzrbx-sync')->name('sync');
});

// Route khusus antarpeladen, di luar grup web. Signature dan GET Status sama-sama diperiksa.
Route::post('api/hrz/roblox/midtrans', [Roblox::class, 'notify'])->name('hrz.rbx.notify');
