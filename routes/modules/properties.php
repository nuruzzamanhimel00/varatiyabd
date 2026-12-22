<?php

use App\Http\Controllers\Admin\PropertyModerationController;
use App\Http\Controllers\Seller\PropertyController;
use App\Http\Controllers\Seller\PropertyImageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved'])->group(function (): void {
    Route::middleware('role:seller')->prefix('my-properties')->name('seller.properties.')->group(function (): void {
        Route::get('/', [PropertyController::class, 'index'])->name('index');
        Route::get('/create', [PropertyController::class, 'create'])->name('create');
        Route::post('/', [PropertyController::class, 'store'])->name('store');

        Route::prefix('{property}')->group(function (): void {
            Route::get('/edit', [PropertyController::class, 'edit'])->name('edit');
            Route::put('/', [PropertyController::class, 'update'])->name('update');
            Route::delete('/', [PropertyController::class, 'destroy'])->name('destroy');
            Route::post('/submit', [PropertyController::class, 'submit'])->name('submit');
            Route::post('/mark-rented', [PropertyController::class, 'markRented'])->name('mark-rented');
            Route::post('/mark-unavailable', [PropertyController::class, 'markUnavailable'])->name('mark-unavailable');
            Route::post('/reactivate', [PropertyController::class, 'reactivate'])->name('reactivate');
            Route::post('/renew', [PropertyController::class, 'renew'])->name('renew');

            Route::scopeBindings()->name('images.')->group(function (): void {
                Route::post('/images', [PropertyImageController::class, 'store'])->name('store');
                Route::post('/images/reorder', [PropertyImageController::class, 'reorder'])->name('reorder');
                Route::delete('/images/{image}', [PropertyImageController::class, 'destroy'])->name('destroy');
                Route::post('/images/{image}/cover', [PropertyImageController::class, 'cover'])->name('cover');
            });
        });
    });

    Route::middleware('role:admin')->prefix('admin/properties')->name('admin.properties.')->group(function (): void {
        Route::get('/', [PropertyModerationController::class, 'index'])->name('index');

        Route::prefix('{property}')->group(function (): void {
            Route::get('/', [PropertyModerationController::class, 'show'])->name('show')->withTrashed();
            Route::post('/approve', [PropertyModerationController::class, 'approve'])->name('approve')->withTrashed();
            Route::post('/reject', [PropertyModerationController::class, 'reject'])->name('reject')->withTrashed();
            Route::post('/request-changes', [PropertyModerationController::class, 'requestChanges'])->name('request-changes')->withTrashed();
            Route::post('/notes', [PropertyModerationController::class, 'note'])->name('note')->withTrashed();
            Route::post('/archive', [PropertyModerationController::class, 'archive'])->name('archive')->withTrashed();
        });
    });
});
