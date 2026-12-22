<?php

use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Engagement\FavouriteController;
use App\Http\Controllers\Engagement\InquiryController;
use App\Http\Controllers\Engagement\NotificationController;
use App\Http\Controllers\Engagement\PropertyReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Engagement: inquiries, favourites, reports, notifications (SRS 10, 11, 13.5, 14)
|--------------------------------------------------------------------------
| Everything here needs a signed-in, approved account. Listings are bound by
| id (`{property:id}`) because the public URL uses the slug.
*/
Route::middleware(['auth', 'approved'])->group(function (): void {
    Route::post('/properties/{property:id}/contact', [InquiryController::class, 'store'])
        ->name('inquiries.store');
    Route::get('/my-inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
    Route::patch('/my-inquiries/{inquiry}', [InquiryController::class, 'update'])->name('inquiries.update');

    Route::post('/favourites/{property:id}', [FavouriteController::class, 'toggle'])
        ->withTrashed()
        ->middleware('throttle:60,1,favourites')
        ->name('favourites.toggle');
    Route::get('/my-favorites', [FavouriteController::class, 'index'])->name('favourites.index');

    Route::post('/properties/{property:id}/report', [PropertyReportController::class, 'store'])
        ->name('reports.store');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])
        ->whereUuid('id')
        ->name('notifications.read');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/property-reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/property-reports/{report}', [ReportController::class, 'show'])->name('reports.show');
        Route::post('/property-reports/{report}/resolve', [ReportController::class, 'resolve'])->name('reports.resolve');
        Route::post('/property-reports/{report}/dismiss', [ReportController::class, 'dismiss'])->name('reports.dismiss');
    });
});
