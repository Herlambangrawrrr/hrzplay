<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MlbbLookupController;

Route::post('/hrz/account/mlbb', MlbbLookupController::class)
    ->middleware('throttle:hrz-mlbb-lookup')
    ->name('hrz.mlbb.lookup');
