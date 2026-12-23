<?php

use App\Http\Controllers\Admin\AnalyticsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Analytics module: admin platform analytics (SRS 23)
|--------------------------------------------------------------------------
| Loaded twice by routes/web.php (root = Bangla, /en = English).
*/
Route::middleware(['auth', 'approved', 'role:admin'])->prefix('admin')->name('admin.analytics.')->group(function (): void {
    Route::get('analytics', [AnalyticsController::class, 'index'])->name('index');
});
