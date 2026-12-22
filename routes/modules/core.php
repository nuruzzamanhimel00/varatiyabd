<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

if (app()->environment('local')) {
    Route::inertia('/_design', 'design-system')->name('design-system');
}
