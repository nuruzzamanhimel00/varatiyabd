<?php

use App\Http\Middleware\EnforceMaintenanceMode;
use App\Http\Middleware\EnsureAccountApproved;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Support\Locale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Inertia\Middleware\EncryptHistory;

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

        // Run the status/role gates before route-model binding so a forbidden user gets the same
        // answer for an existing and a missing id (no 404-vs-403 existence oracle).
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: EnsureAccountApproved::class);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: EnsureRole::class);
        // The gates build locale-aware redirects, so the locale must be resolved before them.
        $middleware->prependToPriorityList(before: EnsureAccountApproved::class, prepend: SetLocale::class);
        // Maintenance mode answers before any role or approval gate can (needs the locale and session).
        $middleware->prependToPriorityList(before: EnsureAccountApproved::class, prepend: EnforceMaintenanceMode::class);

        // Reject unknown Host headers (poisoned reset/verification links). Laravel skips this in the
        // local environment and in tests; production trusts APP_URL, its subdomains and TRUSTED_HOSTS.
        $middleware->trustHosts(at: fn (): array => config('varatiya.trusted_hosts', []));

        $middleware->web(append: [
            SecurityHeaders::class,
            EncryptHistory::class,
            SetLocale::class,
            HandleInertiaRequests::class,
            EnforceMaintenanceMode::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
            $status = $response->statusCode();

            if (! in_array($status, [403, 404, 419, 429, 500, 503], true)) {
                return null;
            }

            if (app()->hasDebugModeEnabled() && $status >= 500) {
                return null;
            }

            if ($response->request->expectsJson() && ! $response->request->header('X-Inertia')) {
                return null;
            }

            return $response->render('errors/show', ['status' => $status])->withSharedData();
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
