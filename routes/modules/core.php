<?php

use App\Http\Controllers\Public\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

if (app()->environment('local')) {
    Route::inertia('/_design', 'design-system')->name('design-system');
}
