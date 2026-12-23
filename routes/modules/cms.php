<?php

use App\Http\Controllers\Admin\CmsPageController;
use App\Http\Controllers\Public\CustomPageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CMS pages: admin-editable information pages
|--------------------------------------------------------------------------
| Admin: /admin/pages (overrides of the built-in pages and custom pages).
| Public: /p/{slug} serves published custom pages; built-in pages keep their
| own URLs (routes/modules/pages.php) and read their text through the same
| service. Loaded twice by routes/web.php (root = Bangla, /en = English).
*/
Route::middleware(['auth', 'approved', 'role:admin'])->prefix('admin/pages')->name('admin.pages.')->group(function (): void {
    Route::get('/', [CmsPageController::class, 'index'])->name('index');
    Route::get('create', [CmsPageController::class, 'create'])->name('create');
    Route::get('{cmsPage}/edit', [CmsPageController::class, 'edit'])->name('edit');
    Route::get('{cmsPage}/preview', [CmsPageController::class, 'preview'])->name('preview');

    Route::middleware('throttle:60,1,admin-cms')->group(function (): void {
        Route::post('/', [CmsPageController::class, 'store'])->name('store');
        Route::put('{cmsPage}', [CmsPageController::class, 'update'])->name('update');
        Route::patch('{cmsPage}/publish', [CmsPageController::class, 'publish'])->name('publish');
        Route::patch('{cmsPage}/unpublish', [CmsPageController::class, 'unpublish'])->name('unpublish');
        Route::post('{cmsPage}/image', [CmsPageController::class, 'storeImage'])->name('image.store');
        Route::delete('{cmsPage}/image', [CmsPageController::class, 'destroyImage'])->name('image.destroy');
        Route::delete('{cmsPage}', [CmsPageController::class, 'destroy'])->name('destroy');
    });
});

// Slug rules are enforced in the controller (404), not with a route constraint.
Route::get('/p/{slug}', [CustomPageController::class, 'show'])->name('pages.custom.show');
