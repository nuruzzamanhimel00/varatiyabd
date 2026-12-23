<?php

use App\Http\Controllers\Admin\EmailLogController;
use App\Http\Controllers\Admin\EmailTemplateController;
use App\Http\Controllers\Dashboard\EmailPreferenceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Email module: user preferences, admin templates and delivery log (SRS 14)
|--------------------------------------------------------------------------
| Loaded twice by routes/web.php (root = Bangla, /en = English).
*/
Route::middleware(['auth', 'approved'])->group(function (): void {
    Route::patch('/settings/email-preferences', [EmailPreferenceController::class, 'update'])
        ->middleware('throttle:30,1,email-preferences')
        ->name('settings.email-preferences.update');
});

Route::middleware(['auth', 'approved', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::prefix('email-templates')->name('email-templates.')->group(function (): void {
        Route::get('/', [EmailTemplateController::class, 'index'])->name('index');
        Route::get('{type}', [EmailTemplateController::class, 'edit'])->name('edit');
        Route::put('{type}', [EmailTemplateController::class, 'update'])->middleware('throttle:30,1,admin-email')->name('update');
        Route::delete('{type}', [EmailTemplateController::class, 'destroy'])->middleware('throttle:30,1,admin-email')->name('destroy');
    });

    Route::get('email-logs', [EmailLogController::class, 'index'])->name('email-logs.index');
});
