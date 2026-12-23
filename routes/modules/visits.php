<?php

use App\Http\Controllers\Admin\VisitRequestController as AdminVisitRequestController;
use App\Http\Controllers\Visits\VisitRequestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Property visit requests (SRS 12)
|--------------------------------------------------------------------------
| Coordination only: no booking, no payment. Everything needs a signed-in,
| approved account. Listings are bound by id (`{property:id}`) because the
| public URL uses the slug.
*/
Route::middleware(['auth', 'approved'])->group(function (): void {
    Route::post('/properties/{property:id}/visit-requests', [VisitRequestController::class, 'store'])
        ->name('visits.store');
    Route::get('/my-visits', [VisitRequestController::class, 'index'])->name('visits.index');

    Route::prefix('/visit-requests/{visitRequest}')->name('visits.')->group(function (): void {
        Route::post('/accept', [VisitRequestController::class, 'accept'])->name('accept');
        Route::post('/reject', [VisitRequestController::class, 'reject'])->name('reject');
        Route::post('/reschedule', [VisitRequestController::class, 'reschedule'])->name('reschedule');
        Route::post('/complete', [VisitRequestController::class, 'complete'])->name('complete');
        Route::post('/cancel', [VisitRequestController::class, 'cancel'])->name('cancel');
        Route::post('/accept-reschedule', [VisitRequestController::class, 'acceptReschedule'])->name('accept-reschedule');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/visit-requests', [AdminVisitRequestController::class, 'index'])->name('visits.index');
    });
});
