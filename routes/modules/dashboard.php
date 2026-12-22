<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\SettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Dashboards: role-aware home, admin overview and account settings.
| Loaded twice (root = Bangla, /en = English).
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'approved'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::middleware('role:admin')->get('/admin/dashboard', AdminDashboardController::class)->name('admin.dashboard');
});
