<?php

use App\Models\Property;
use App\Services\Settings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

const UTTARA = '23.872,90.418';
const AZAMPUR = '23.8687,90.4003';

beforeEach(function (): void {
    Http::preventStrayRequests();
    config(['varatiya.routing.url' => 'https://osrm.test/routed-{profile}/route/v1/driving']);
});

/**
 * @param  list<array{0: float, 1: float}>  $line
 * @return array<string, mixed>
 */
function osrmStep(string $type, array $line, float $distance = 100, string $name = '', ?string $modifier = null, ?int $exit = null): array
{
    return [
        'maneuver' => array_filter(['type' => $type, 'modifier' => $modifier, 'exit' => $exit]),
        'name' => $name,
        'distance' => $distance,
        'duration' => $distance / 5,
        'geometry' => ['coordinates' => $line],
    ];
}

/** @return array<string, mixed> */
function osrmAnswer(): array
{
    return ['code' => 'Ok', 'routes' => [[
        'distance' => 600.04,
        'duration' => 120.0,
        'legs' => [['steps' => [
            osrmStep('depart', [[90.418, 23.872], [90.417, 23.872]], 100, 'গলি'),
            osrmStep('turn', [[90.417, 23.872], [90.417, 23.870]], 200, 'মাজার সড়ক', 'left'),
            osrmStep('new name', [[90.417, 23.870], [90.416, 23.870]], 50, 'মাজার সড়ক', 'straight'),
            osrmStep('roundabout', [[90.416, 23.870], [90.415, 23.870]], 20, 'N3', 'right', 2),
            osrmStep('exit roundabout', [[90.415, 23.870], [90.4003, 23.8687]], 230, 'N3', 'right', 2),
            osrmStep('arrive', [[90.4003, 23.8687], [90.4003, 23.8687]], 0, 'N3'),
        ]]],
    ]]];
}

it('turns the answer of the routing server into one line with the turns on it', function (): void {
    Http::fake(['osrm.test/*' => Http::response(osrmAnswer())]);

    $route = $this->getJson('/map/route?mode=car&points='.UTTARA.';'.AZAMPUR)->assertOk()->assertJsonCount(1, 'data')->json('data.0');

    expect($route['distance'])->toBe(600)
        ->and($route['via'])->toBe(['মাজার সড়ক', 'N3'])
        ->and($route['geometry'])->toHaveCount(6)
        ->and($route['stops'])->toBe([5])
        ->and(array_column($route['steps'], 'turn'))->toBe(['depart', 'left', 'roundabout', 'arrive'])
        ->and(array_column($route['steps'], 'index'))->toBe([0, 1, 3, 5])
        ->and($route['steps'][1]['distance'])->toBe(250)
        ->and($route['steps'][2])->toMatchArray(['exit' => 2, 'distance' => 250, 'name' => 'N3']);
});

it('asks the right profile, for alternatives only when there are no stops', function (string $mode, string $profile): void {
    Http::fake(['osrm.test/*' => Http::response(osrmAnswer())]);

    $this->getJson("/map/route?mode={$mode}&points=".UTTARA.';'.AZAMPUR)->assertOk();
    $this->getJson("/map/route?mode={$mode}&points=".UTTARA.';23.87,90.41;'.AZAMPUR)->assertOk();

    Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), "https://osrm.test/routed-{$profile}/route/v1/driving/90.41800,23.87200;90.40030,23.86870?")
        && $request['alternatives'] === '2');
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '90.41000,23.87000;') && $request['alternatives'] === 'false');
})->with([['car', 'car'], ['walk', 'foot'], ['bicycle', 'bike']]);

it('rejects bad input before asking anybody', function (string $query, string $field): void {
    Http::fake();

    $this->getJson('/map/route?'.$query)->assertUnprocessable()->assertJsonValidationErrors($field);

    Http::assertNothingSent();
})->with([
    'unknown mode' => ['mode=plane&points='.UTTARA.';'.AZAMPUR, 'mode'],
    'one point' => ['mode=car&points='.UTTARA, 'points'],
    'six points' => ['mode=car&points='.implode(';', array_fill(0, 6, UTTARA)), 'points'],
    'not a point' => ['mode=car&points='.UTTARA.';https://example.com', 'points'],
    'outside Bangladesh' => ['mode=car&points='.UTTARA.';28.6,77.2', 'points'],
    'too far to walk' => ['mode=walk&points='.UTTARA.';22.3569,91.7832', 'points'],
]);

it('remembers an answer for a while', function (): void {
    Http::fake(['osrm.test/*' => Http::response(osrmAnswer())]);
    $url = '/map/route?mode=car&points='.UTTARA.';'.AZAMPUR;

    expect($this->getJson($url)->json('data'))->toBe($this->getJson($url)->json('data'));

    Http::assertSentCount(1);
});

it('says so when there is no way between the points', function (): void {
    Http::fake(['osrm.test/*' => Http::response(['code' => 'NoRoute'], 400)]);

    $this->getJson('/map/route?mode=car&points='.UTTARA.';'.AZAMPUR)->assertOk()->assertExactJson(['data' => []]);
});

it('leaves a failing routing server alone for a while', function (string $failure): void {
    Http::fake(['osrm.test/*' => $failure === 'error page'
        ? Http::response('<html>', 502)
        : fn () => throw new ConnectionException('timeout')]);

    $this->getJson('/map/route?mode=car&points='.UTTARA.';'.AZAMPUR)->assertServiceUnavailable();
    $this->getJson('/map/route?mode=walk&points='.UTTARA.';'.AZAMPUR)->assertServiceUnavailable();

    expect(count(Http::recorded()))->toBeLessThanOrEqual(1);

    $this->travel(31)->seconds();
    Http::swap(new Factory);
    Http::fake(['osrm.test/*' => Http::response(osrmAnswer())]);

    $this->getJson('/map/route?mode=car&points='.UTTARA.';'.AZAMPUR)->assertOk();
})->with(['error page', 'no connection']);

it('limits what the whole site asks of the routing server', function (): void {
    config(['varatiya.routing.max_per_minute' => 1]);
    Http::fake(['osrm.test/*' => Http::response(osrmAnswer())]);

    $this->getJson('/map/route?mode=car&points='.UTTARA.';'.AZAMPUR)->assertOk();
    $this->getJson('/map/route?mode=walk&points='.UTTARA.';'.AZAMPUR)->assertServiceUnavailable();

    Http::assertSentCount(1);
});

it('can be switched off by the admin or by leaving the server out', function (string $by): void {
    $by === 'admin'
        ? app(Settings::class)->update('map', ['directions' => false])
        : config(['varatiya.routing.url' => '']);
    Http::fake();
    $property = Property::factory()->approved()->create(['latitude' => 23.8, 'longitude' => 90.4]);

    $this->getJson('/map/route?mode=car&points='.UTTARA.';'.AZAMPUR)->assertNotFound();
    $this->get('/map-search?to='.$property->id)
        ->assertInertia(fn (AssertableInertia $page) => $page->where('map.directions', false)->where('directions', null));

    Http::assertNothingSent();
})->with(['admin', 'no server']);

it('opens the directions a link asks for', function (): void {
    $property = Property::factory()->approved()->create(['latitude' => 23.81, 'longitude' => 90.41]);
    $hidden = Property::factory()->create(['latitude' => 23.81, 'longitude' => 90.41]);

    $this->get("/map-search?to={$property->id}&mode=walk")->assertInertia(fn (AssertableInertia $page) => $page
        ->where('directions', ['name' => $property->title, 'lat' => 23.81, 'lng' => 90.41, 'propertyId' => $property->id, 'mode' => 'walk'])
        ->where('seo.robots', 'noindex,follow'));
    $this->get('/map-search?to=23.8687,90.4003&to_name=Azampur&mode=plane')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('directions', ['name' => 'Azampur', 'lat' => 23.8687, 'lng' => 90.4003, 'propertyId' => null, 'mode' => null]));

    foreach (["to={$hidden->id}", 'to=999999', 'to=abc', 'to[]=1', 'to=1,2'] as $query) {
        $this->get('/map-search?'.$query)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('directions', null));
    }
});
