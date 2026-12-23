<?php

use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\ReviewReportController;
use App\Http\Controllers\Reviews\ReviewController;
use App\Http\Controllers\Seller\ReviewController as SellerReviewController;
use App\Http\Middleware\EnsureReviewsEnabled;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Reviews and ratings (SRS 16), shipped switched off
|--------------------------------------------------------------------------
| Everything a visitor or seller can reach sits behind EnsureReviewsEnabled
| (settings `reviews.enabled`): while it is off these URLs are a plain 404.
| The seller's reviews are shown on the existing public profile, so the
| module adds no public GET route. Admin moderation stays reachable while the
| module is off so moderators can prepare; its pages say so. Throttle buckets
| are named. Loaded twice (root = Bangla, /en = English).
*/
Route::middleware(['auth', 'approved'])->group(function (): void {
    Route::middleware(EnsureReviewsEnabled::class)->group(function (): void {
        Route::post('/sellers/{seller}/reviews', [ReviewController::class, 'store'])
            ->middleware('throttle:5,60,reviews-write')
            ->name('reviews.store');
        Route::post('/reviews/{review}/report', [ReviewController::class, 'report'])
            ->middleware('throttle:10,60,reviews-report')
            ->name('reviews.report');

    });

    Route::middleware(['role:seller', EnsureReviewsEnabled::class])->group(function (): void {
        Route::get('/my-reviews', [SellerReviewController::class, 'index'])->name('seller.reviews.index');
        Route::post('/my-reviews/{review}/reply', [SellerReviewController::class, 'reply'])
            ->middleware('throttle:20,60,reviews-reply')
            ->name('seller.reviews.reply');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::get('/reviews/reports', [ReviewReportController::class, 'index'])->name('reviews.reports.index');
        Route::post('/reviews/reports/{reviewReport}/dismiss', [ReviewReportController::class, 'dismiss'])->name('reviews.reports.dismiss');
        Route::post('/reviews/reports/{reviewReport}/hide', [ReviewReportController::class, 'hide'])->name('reviews.reports.hide');
        Route::post('/reviews/reports/{reviewReport}/warn', [ReviewReportController::class, 'warn'])->name('reviews.reports.warn');
        Route::post('/reviews/{review}/approve', [AdminReviewController::class, 'approve'])->name('reviews.approve');
        Route::post('/reviews/{review}/reject', [AdminReviewController::class, 'reject'])->name('reviews.reject');
        Route::post('/reviews/{review}/hide', [AdminReviewController::class, 'hide'])->name('reviews.hide');
        Route::post('/reviews/{review}/restore', [AdminReviewController::class, 'restore'])->name('reviews.restore');
    });
});
