<?php

use App\Http\Controllers\SavedSearches\SavedSearchController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Saved searches (SRS 11.2)
|--------------------------------------------------------------------------
| Signed-in, approved accounts only. Every record is looked up through the
| policy, so someone else's id answers 404.
*/
Route::middleware(['auth', 'approved'])->group(function (): void {
    Route::get('/my-saved-searches', [SavedSearchController::class, 'index'])->name('saved-searches.index');

    Route::post('/saved-searches', [SavedSearchController::class, 'store'])
        ->middleware('throttle:30,1,saved-searches')
        ->name('saved-searches.store');

    Route::patch('/saved-searches/{savedSearch}', [SavedSearchController::class, 'update'])
        ->name('saved-searches.update');

    Route::patch('/saved-searches/{savedSearch}/notifications', [SavedSearchController::class, 'notifications'])
        ->name('saved-searches.notifications');

    Route::delete('/saved-searches/{savedSearch}', [SavedSearchController::class, 'destroy'])
        ->name('saved-searches.destroy');
});
