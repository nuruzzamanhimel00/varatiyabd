<?php

use App\Http\Controllers\Seo\AdsTxtController;
use App\Http\Controllers\Seo\RobotsController;
use App\Http\Controllers\Seo\SitemapController;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| SEO endpoints (robots.txt, sitemap.xml). Loaded once, at the root only.
|--------------------------------------------------------------------------
| Plain, cacheable responses for crawlers: no session, cookies or Inertia.
| Owned by the SEO agent.
*/
Route::withoutMiddleware([
    StartSession::class,
    ShareErrorsFromSession::class,
    AddQueuedCookiesToResponse::class,
    EncryptCookies::class,
    PreventRequestForgery::class,
    HandleInertiaRequests::class,
])->group(function (): void {
    Route::get('/robots.txt', RobotsController::class)->name('seo.robots');
    Route::get('/ads.txt', AdsTxtController::class)->name('seo.ads-txt');
    Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('seo.sitemap');
    Route::get('/sitemap-{part}.xml', [SitemapController::class, 'part'])
        ->where('part', '[0-9]+')
        ->name('seo.sitemap.part');
});
