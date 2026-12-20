<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GameController;

Route::view('/', 'home')->name('home');

Route::get('/games', [GameController::class, 'index'])
    ->name('games.index');

Route::get('/games/{slug}', [GameController::class, 'show'])
    ->name('games.show');
