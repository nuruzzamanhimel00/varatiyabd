<?php

use App\Http\Controllers\Admin\AttributeDefinitionController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\SubcategoryController;
use App\Http\Controllers\ReferenceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Catalog module: reference data endpoints and admin category/location CRUD
|--------------------------------------------------------------------------
| This file is loaded twice by routes/web.php (root = Bangla, /en = English),
| so route names here must stay unique and never carry the `en.` prefix.
*/

// Public cascading selects. The third throttle argument gives them their own bucket.
Route::middleware('throttle:60,1,reference')->prefix('reference')->name('reference.')->group(function (): void {
    Route::get('divisions', [ReferenceController::class, 'divisions'])->name('divisions');
    Route::get('districts', [ReferenceController::class, 'districts'])->name('districts');
    Route::get('cities', [ReferenceController::class, 'cities'])->name('cities');
    Route::get('upazilas', [ReferenceController::class, 'upazilas'])->name('upazilas');
    Route::get('areas', [ReferenceController::class, 'areas'])->name('areas');
    Route::get('categories', [ReferenceController::class, 'categories'])->name('categories');
});

Route::middleware(['auth', 'approved', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::prefix('property-categories')->name('categories.')->group(function (): void {
        Route::get('/', [CategoryController::class, 'index'])->name('index');
        Route::post('/', [CategoryController::class, 'store'])->name('store');
        Route::get('{category}', [CategoryController::class, 'show'])->whereNumber('category')->name('show');
        Route::put('{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('update');
        Route::delete('{category}', [CategoryController::class, 'destroy'])->whereNumber('category')->name('destroy');
        Route::patch('{category}/toggle', [CategoryController::class, 'toggle'])->whereNumber('category')->name('toggle');
        Route::patch('{category}/move', [CategoryController::class, 'move'])->whereNumber('category')->name('move');

        Route::prefix('{category}/subcategories')->whereNumber(['category', 'subcategory'])->name('subcategories.')->group(function (): void {
            Route::post('/', [SubcategoryController::class, 'store'])->name('store');
            Route::put('{subcategory}', [SubcategoryController::class, 'update'])->name('update');
            Route::delete('{subcategory}', [SubcategoryController::class, 'destroy'])->name('destroy');
            Route::patch('{subcategory}/toggle', [SubcategoryController::class, 'toggle'])->name('toggle');
            Route::patch('{subcategory}/move', [SubcategoryController::class, 'move'])->name('move');
        });

        Route::prefix('{category}/attributes')->whereNumber(['category', 'attribute'])->name('attributes.')->group(function (): void {
            Route::post('/', [AttributeDefinitionController::class, 'store'])->name('store');
            Route::put('{attribute}', [AttributeDefinitionController::class, 'update'])->name('update');
            Route::delete('{attribute}', [AttributeDefinitionController::class, 'destroy'])->name('destroy');
            Route::patch('{attribute}/toggle', [AttributeDefinitionController::class, 'toggle'])->name('toggle');
            Route::patch('{attribute}/move', [AttributeDefinitionController::class, 'move'])->name('move');
        });
    });

    Route::prefix('locations')->name('locations.')->group(function (): void {
        $levels = 'division|district|city|upazila|area';

        Route::get('/', [LocationController::class, 'index'])->name('index');
        Route::post('/', [LocationController::class, 'store'])->name('store');
        Route::put('{level}/{id}', [LocationController::class, 'update'])->where(['level' => $levels, 'id' => '[0-9]+'])->name('update');
        Route::delete('{level}/{id}', [LocationController::class, 'destroy'])->where(['level' => $levels, 'id' => '[0-9]+'])->name('destroy');
        Route::patch('{level}/{id}/toggle', [LocationController::class, 'toggle'])->where(['level' => $levels, 'id' => '[0-9]+'])->name('toggle');
        Route::patch('{level}/{id}/move', [LocationController::class, 'move'])->where(['level' => $levels, 'id' => '[0-9]+'])->name('move');
    });
});
