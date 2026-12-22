<?php

use App\Http\Middleware\EnsureAccountApproved;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Support\Locale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'approved' => EnsureAccountApproved::class,
            'role' => EnsureRole::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request): string => Locale::path(
            $request->is('admin', 'admin/*', 'en/admin', 'en/admin/*') ? '/admin/login' : '/login',
            str_starts_with($request->path(), 'en') ? 'en' : Locale::default(),
        ));

        $middleware->redirectUsersTo(fn (Request $request): string => Locale::route(
            $request->user()?->landingRouteName() ?? 'home',
            absolute: false,
        ));

        $middleware->web(append: [
            SetLocale::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
