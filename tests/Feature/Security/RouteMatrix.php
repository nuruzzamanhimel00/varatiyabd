<?php

use App\Http\Middleware\EnsureAccountApproved;
use App\Http\Middleware\EnsureRole;
use App\Models\Division;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Models\PropertyImage;
use App\Models\PropertyReport;
use App\Models\PropertySubcategory;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Str;

/**
 * Route access matrix helpers (used by RouteAuthorizationTest).
 *
 * Every route is classified from its resolved middleware stack. A route that
 * is neither `auth` nor `guest` is public and MUST be on the explicit
 * allow-list below, so a forgotten middleware group fails the suite.
 */

/**
 * Public (no authentication) route names. The `en.` copies are matched too.
 * Anything not listed here and without `auth`/`guest` middleware is a failure.
 *
 * @return list<string>
 */
function matrixPublicAllowList(): array
{
    return [
        'home', 'categories.show', 'locations.show', 'properties.index', 'properties.show', 'sellers.show',
        'map-search', 'map-search.data', 'map-search.markers', 'map-search.card', 'map.search', 'map.places', 'map.route',
        'pages.about', 'pages.contact', 'pages.faq', 'pages.help', 'pages.how-it-works',
        'pages.privacy', 'pages.safety', 'pages.terms', 'pages.custom.show',
        'reference.divisions', 'reference.districts', 'reference.cities', 'reference.upazilas',
        'reference.areas', 'reference.categories', 'places.autocomplete',
        'seo.robots', 'seo.ads-txt', 'seo.sitemap', 'seo.sitemap.part',
    ];
}

/**
 * Public (no authentication) routes that deliberately accept POST. Each must be throttled.
 *
 * @return list<string>
 */
function matrixPublicPostAllowList(): array
{
    return ['contact.store'];
}

/**
 * Routes that need a signed-in user but deliberately NOT an approved account
 * (the status screen, sign-out and email verification).
 *
 * @return list<string>
 */
function matrixAuthOnlyAllowList(): array
{
    return ['account.status', 'logout', 'verification.notice', 'verification.verify', 'verification.send'];
}

/**
 * Unnamed framework routes that are public on purpose.
 *
 * @return list<string>
 */
function matrixFrameworkPublicUris(): array
{
    return ['up', '{fallbackPlaceholder}'];
}

/**
 * @return list<string> short middleware tokens, e.g. `auth`, `guest`, `approved`, `role:admin`, `throttle:6,1`
 */
function matrixTokens(Route $route): array
{
    /** @var Router $router */
    $router = app('router');

    $resolved = $router->resolveMiddleware($route->gatherMiddleware(), $route->excludedMiddleware());

    return collect($resolved)
        ->filter(fn ($middleware): bool => is_string($middleware))
        ->map(function (string $middleware): string {
            [$class, $params] = array_pad(explode(':', $middleware, 2), 2, null);

            $short = match (true) {
                $class === Authenticate::class, $class === 'auth' => 'auth',
                $class === RedirectIfAuthenticated::class, $class === 'guest' => 'guest',
                $class === EnsureAccountApproved::class, $class === 'approved' => 'approved',
                $class === EnsureRole::class, $class === 'role' => 'role',
                str_contains($class, 'ThrottleRequests'), $class === 'throttle' => 'throttle',
                str_contains($class, 'ValidateSignature'), $class === 'signed' => 'signed',
                default => $class,
            };

            return $params === null ? $short : $short.':'.$params;
        })
        ->values()
        ->all();
}

/**
 * @return list<array{name: string, uri: string, method: string, tokens: list<string>, route: Route, locale: string}>
 */
function matrixRoutes(): array
{
    $routes = [];

    foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
        $uri = $route->uri();
        $action = $route->getActionName();
        $isApp = str_starts_with($action, 'App\\') || $action === 'Closure' || in_array($uri, matrixFrameworkPublicUris(), true);

        // Framework storage-serve routes are asserted separately (signed URLs only).
        // Vendor routes (Boost browser-logs, Inertia, ...) are reported separately.
        if (! $isApp || str_starts_with((string) $route->getName(), 'storage.')) {
            continue;
        }

        $method = collect($route->methods())->first(fn (string $m): bool => $m !== 'HEAD');

        $routes[] = [
            'name' => (string) ($route->getName() ?? ''),
            'uri' => $uri,
            'method' => $method,
            'tokens' => matrixTokens($route),
            'route' => $route,
            'locale' => $uri === 'en' || str_starts_with($uri, 'en/') ? 'en' : 'bn',
        ];
    }

    return $routes;
}

/**
 * @param  array<string, mixed>  $entry
 */
function matrixHas(array $entry, string $token): bool
{
    foreach ($entry['tokens'] as $candidate) {
        if ($candidate === $token || str_starts_with($candidate, $token.':')) {
            return true;
        }
    }

    return false;
}

/**
 * @param  array<string, mixed>  $entry
 */
function matrixRoles(array $entry): array
{
    foreach ($entry['tokens'] as $candidate) {
        if (str_starts_with($candidate, 'role:')) {
            return explode(',', substr($candidate, 5));
        }
    }

    return [];
}

function matrixBaseName(string $name): string
{
    return Str::startsWith($name, 'en.') ? substr($name, 3) : $name;
}

/**
 * Real model rows so route-model binding resolves (a 404 would hide guard behaviour).
 *
 * @return array<string, mixed>
 */
function matrixFixtures(): array
{
    $seller = User::factory()->approved()->seller()->create();
    $property = Property::factory()->approved()->withImages(1)->create(['user_id' => $seller->id]);
    $category = PropertyCategory::factory()->create();

    return [
        'property' => $property,
        'image' => PropertyImage::query()->where('property_id', $property->id)->firstOrFail(),
        'inquiry' => Inquiry::factory()->create(['property_id' => $property->id]),
        'report' => PropertyReport::factory()->create(['property_id' => $property->id]),
        'user' => User::factory()->pending()->create(),
        'category' => $category,
        'subcategory' => PropertySubcategory::factory()->create(['category_id' => $category->id]),
        'attribute' => PropertyAttributeDefinition::factory()->create(['category_id' => $category->id]),
        'division' => Division::factory()->create(),
    ];
}

/**
 * Concrete URL for a route, filling every placeholder.
 *
 * @param  array<string, mixed>  $entry
 * @param  array<string, mixed>  $fixtures
 */
function matrixUrl(array $entry, array $fixtures): string
{
    /** @var Route $route */
    $route = $entry['route'];
    $uri = '/'.ltrim($entry['uri'], '/');
    $base = matrixBaseName($entry['name']);

    return (string) preg_replace_callback('/\{(\w+)\??\}/', function (array $match) use ($route, $fixtures, $base): string {
        $name = $match[1];
        $field = $route->bindingFieldFor($name) ?? 'id';

        return match (true) {
            $name === 'level' => 'division',
            $name === 'id' && $base === 'notifications.read' => (string) Str::uuid(),
            $name === 'id' => (string) $fixtures['division']->getKey(),
            $name === 'kind' => 'division',
            $name === 'slug' => (string) $fixtures['division']->slug,
            $name === 'part' => '1',
            $name === 'token' => 'token',
            $name === 'hash' => 'hash',
            isset($fixtures[$name]) => (string) $fixtures[$name]->{$field},
            default => '1',
        };
    }, $uri);
}

function matrixStatusUrl(string $locale): string
{
    return $locale === 'en' ? '/en/account/status' : '/account/status';
}

function matrixLoginPath(array $entry): string
{
    $admin = str_starts_with(ltrim($entry['uri'], '/'), 'admin/') || str_starts_with(ltrim($entry['uri'], '/'), 'en/admin/');
    $prefix = $entry['locale'] === 'en' ? '/en' : '';

    return $prefix.($admin ? '/admin/login' : '/login');
}
