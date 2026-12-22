<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module route loader
|--------------------------------------------------------------------------
| Each feature module owns one file in routes/modules (auth, catalog,
| properties, discovery, engagement, admin, ...). Every file is loaded twice:
| once at the root (Bangla, default) and once under /en with `en.` route names.
| Modules never edit this file.
*/
$modules = glob(__DIR__.'/modules/*.php') ?: [];
sort($modules);

$loadModules = static function () use ($modules): void {
    foreach ($modules as $module) {
        require $module;
    }
};

$loadModules();

Route::prefix('en')->name('en.')->group($loadModules);

// Root-only endpoints (robots.txt, sitemap.xml): not duplicated under /en.
require __DIR__.'/seo.php';

// Unknown URLs go through the web middleware group so the branded 404 page
// has the session, the signed-in user and the locale like any other page.
Route::any('{fallbackPlaceholder}', static fn () => abort(404))
    ->where('fallbackPlaceholder', '.*')
    ->fallback();
