<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Developer\DocumentationController;
Route::prefix('developers/docs')->name('developer.docs.')->group(function () {
    Route::get('/', [DocumentationController::class, 'index'])->name('index');
    foreach (['quickstart','authentication','roblox','rate-limits','errors'] as $page) {
        Route::get('/'.$page, [DocumentationController::class, 'show'])->defaults('page', $page)->name($page);
    }
});
