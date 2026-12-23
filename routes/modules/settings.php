<?php

use App\Http\Controllers\Admin\SettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Settings module: schema-driven admin settings (SRS 34)
|--------------------------------------------------------------------------
| Loaded twice by routes/web.php (root = Bangla, /en = English).
*/
Route::middleware(['auth', 'approved', 'role:admin'])->prefix('admin/settings')->name('admin.settings.')->group(function (): void {
    Route::get('/', [SettingsController::class, 'index'])->name('index');
    Route::get('{group}', [SettingsController::class, 'show'])->name('show');
    Route::put('{group}', [SettingsController::class, 'update'])->middleware('throttle:30,1,admin-settings')->name('update');
});
