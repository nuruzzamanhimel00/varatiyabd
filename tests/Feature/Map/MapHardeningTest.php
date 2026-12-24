<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

require_once __DIR__.'/../Discovery/helpers.php';

beforeEach(fn () => Http::preventStrayRequests());

it('limits how often one visitor may call each map endpoint', function (string $name, string $url, int $limit): void {
    foreach (['', 'en.'] as $locale) {
        expect(Route::getRoutes()->getByName($locale.$name)?->gatherMiddleware())
            ->toContain(collect(Route::getRoutes()->getByName($name)?->gatherMiddleware())->first(fn (mixed $middleware): bool => is_string($middleware) && str_starts_with($middleware, "throttle:{$limit},1,")));
    }

    for ($call = 0; $call < $limit; $call++) {
        expect($this->getJson($url)->status())->not->toBe(429);
    }

    $this->getJson($url)->assertTooManyRequests();
})->with([
    'list' => ['map-search.data', '/map-search/data', 60],
    'markers' => ['map-search.markers', '/map-search/markers', 60],
    'card' => ['map-search.card', '/map-search/cards/1', 120],
    'search box' => ['map.search', '/map/search?q=x', 60],
    'places' => ['map.places', '/map/places', 60],
    'route' => ['map.route', '/map/route', 60],
]);

it('survives page numbers far beyond the last page', function (string $page): void {
    publicListing(['latitude' => 23.78, 'longitude' => 90.41]);

    $this->getJson('/map-search/data?page='.$page)->assertOk()->assertJsonPath('data', [])->assertJsonPath('meta.total', 1);
    $this->get('/properties?page='.$page)->assertOk();
})->with(['2', '1000000']);

it('refuses page numbers no database can handle', function (): void {
    $this->getJson('/map-search/data?page=9223372036854775807')->assertUnprocessable()->assertJsonValidationErrors('page');
    $this->get('/properties?page=9223372036854775807')->assertOk();
});

it('sends the routing and address servers nothing about the visitor', function (): void {
    config(['varatiya.geocoding.url' => 'https://photon.test/api/', 'varatiya.routing.url' => 'https://osrm.test/{profile}']);
    Http::fake(['*' => Http::response(['features' => [], 'code' => 'NoRoute'])]);

    $visitor = ['REMOTE_ADDR' => '203.0.113.7', 'HTTP_COOKIE' => 'secret=1', 'HTTP_REFERER' => 'https://site.test/private', 'HTTP_USER_AGENT' => 'VisitorBrowser'];
    $this->withServerVariables($visitor)->getJson('/map/route?mode=car&points=23.78,90.41;23.80,90.42&url=https://evil.test')->assertOk();
    $this->withServerVariables($visitor)->getJson('/map/search?addresses=1&q=mirpur&url=https://evil.test')->assertOk();

    $sent = Http::recorded()->map(fn (array $pair): string => $pair[0]->url().' '.json_encode($pair[0]->headers()).' '.$pair[0]->body());

    expect($sent)->toHaveCount(2)
        ->and($sent->implode(' '))->not->toContain('203.0.113.7')->not->toContain('secret')->not->toContain('site.test')
        ->not->toContain('VisitorBrowser')->not->toContain('evil.test');
});

it('deletes only expired rows from the database cache', function (): void {
    config(['cache.default' => 'database']);
    Cache::put('keep', 'yes', 600);
    Cache::forever('always', 'yes');
    DB::table('cache')->insert(array_map(fn (int $i): array => ['key' => "old-{$i}", 'value' => 'x', 'expiration' => now()->subMinute()->getTimestamp()], range(1, 120)));

    $this->artisan('cache:prune-expired')->expectsOutputToContain('120')->assertSuccessful();

    expect(DB::table('cache')->where('key', 'like', 'old-%')->count())->toBe(0)
        ->and(Cache::get('keep'))->toBe('yes')
        ->and(Cache::get('always'))->toBe('yes');
});

it('leaves other cache stores alone', function (): void {
    $this->artisan('cache:prune-expired')->expectsOutputToContain('nothing to do')->assertSuccessful();
});
