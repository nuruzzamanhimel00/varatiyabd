<?php

use App\Http\Controllers\Public\PageController;
use App\Services\Seo\StaticPages;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Static information pages (SRS 19.1): /about, /contact, /help, /faq,
| /how-it-works, /safety, /terms, /privacy. The route name is `pages.<slug>`;
| the slug is passed to the controller as a route default.
|--------------------------------------------------------------------------
*/
foreach (StaticPages::all() as $slug => $routeName) {
    // /contact is the Contact Us form: routes/modules/support.php owns it (same route name).
    if ($slug === 'contact') {
        continue;
    }

    Route::get("/{$slug}", [PageController::class, 'show'])
        ->defaults('page', $slug)
        ->name($routeName);
}
