<?php

use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\Public\MapPlacesController;
use App\Http\Controllers\Public\MapPlaceSearchController;
use App\Http\Controllers\Public\MapRouteController;
use App\Http\Controllers\Public\MapSearchController;
use App\Http\Controllers\Public\PropertyListController;
use App\Http\Controllers\Public\PropertyShowController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public discovery (SRS 7, 8, 9, 19.1)
|--------------------------------------------------------------------------
| Everything here is guest accessible and only ever shows publicly visible
| listings. `/properties/{property}` takes `{id}` or `{id}-{slug}`.
*/
Route::get('/properties', PropertyListController::class)->name('properties.index');

Route::get('/properties/{property}', PropertyShowController::class)
    ->where('property', '[0-9]+(?:-[^/]*)?')
    ->name('properties.show');

Route::get('/map-search', [MapSearchController::class, 'show'])->name('map-search');

Route::get('/map-search/data', [MapSearchController::class, 'data'])
    ->middleware('throttle:60,1,map-data')
    ->name('map-search.data');

Route::get('/map-search/markers', [MapSearchController::class, 'markers'])
    ->middleware('throttle:60,1,map-markers')
    ->name('map-search.markers');

Route::get('/map-search/cards/{id}', [MapSearchController::class, 'card'])
    ->where('id', '[0-9]{1,18}')
    ->middleware('throttle:120,1,map-cards')
    ->name('map-search.card');

Route::get('/map/search', MapPlaceSearchController::class)
    ->middleware('throttle:60,1,map-places')
    ->name('map.search');

Route::get('/map/places', MapPlacesController::class)
    ->middleware('throttle:60,1,map-nearby')
    ->name('map.places');

Route::get('/map/route', MapRouteController::class)
    ->middleware('throttle:60,1,map-route')
    ->name('map.route');

Route::get('/category/{category:slug}', [LandingController::class, 'category'])->name('categories.show');

Route::get('/location/{kind}/{slug}', [LandingController::class, 'location'])
    ->where('kind', 'division|district|upazila|area')
    ->name('locations.show');
