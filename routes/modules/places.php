<?php

use App\Http\Controllers\Admin\PlaceController;
use App\Http\Controllers\Admin\PlaceImportController;
use App\Http\Controllers\Places\PlaceSuggestionController;
use App\Http\Controllers\Public\PlaceAutocompleteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Place database (SRS 7.7 - 7.10)
|--------------------------------------------------------------------------
| Public: landmark autocomplete for the map search (verified places only).
| Members: suggest a missing place and follow its review (`/my-places`).
| Admin: `/admin/places` list, approval queue, add / edit, CSV import.
| Loaded twice by routes/web.php (root = Bangla, /en = English).
*/
Route::get('/places/suggest', PlaceAutocompleteController::class)
    ->middleware('throttle:'.config('places.autocomplete.throttle'))
    ->name('places.autocomplete');

Route::middleware(['auth', 'approved'])->prefix('my-places')->name('places.mine.')->group(function (): void {
    Route::get('/', [PlaceSuggestionController::class, 'index'])->name('index');
    Route::get('create', [PlaceSuggestionController::class, 'create'])->name('create');
    Route::post('/', [PlaceSuggestionController::class, 'store'])
        ->middleware('throttle:'.config('places.suggest.throttle'))
        ->name('store');
    Route::delete('{place}', [PlaceSuggestionController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'approved', 'role:admin'])->prefix('admin/places')->name('admin.places.')->group(function (): void {
    Route::get('/', [PlaceController::class, 'index'])->name('index');
    Route::get('create', [PlaceController::class, 'create'])->name('create');
    Route::get('duplicates', [PlaceController::class, 'duplicateSearch'])->name('duplicates');

    Route::get('import', [PlaceImportController::class, 'create'])->name('import.create');

    Route::middleware('throttle:60,1,admin-places')->group(function (): void {
        Route::post('/', [PlaceController::class, 'store'])->name('store');
        Route::post('import/preview', [PlaceImportController::class, 'preview'])
            ->middleware('throttle:'.config('places.import.throttle'))
            ->name('import.preview');
        Route::post('import', [PlaceImportController::class, 'store'])->name('import.store');
        Route::put('{place}', [PlaceController::class, 'update'])->name('update');
        Route::patch('{place}/verify', [PlaceController::class, 'verify'])->name('verify');
        Route::patch('{place}/reject', [PlaceController::class, 'reject'])->name('reject');
        Route::patch('{place}/archive', [PlaceController::class, 'archive'])->name('archive');
        Route::patch('{place}/restore', [PlaceController::class, 'restore'])->name('restore');
        Route::patch('{place}/visibility', [PlaceController::class, 'visibility'])->name('visibility');
    });

    Route::get('{place}/edit', [PlaceController::class, 'edit'])->name('edit');
});
