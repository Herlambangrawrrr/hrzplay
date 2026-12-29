<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MlbbLookupController;

Route::post('/hrz/account/mlbb', MlbbLookupController::class)
    ->middleware('throttle:12,1')
    ->name('hrz.mlbb.lookup');
