<?php

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Place;
use App\Models\Upazila;
use App\Services\Settings;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
    config(['varatiya.geocoding.url' => 'https://photon.test/api/']);
});

/** @return array<string, mixed> */
function photonHit(string $name, float $lat, float $lng, array $properties = []): array
{
    return [
        'geometry' => ['coordinates' => [$lng, $lat]],
        'properties' => ['name' => $name, 'type' => 'street', 'city' => 'Dhaka', 'countrycode' => 'BD', ...$properties],
    ];
}

function dhanmondi(): Area
{
    $division = Division::factory()->create(['name_en' => 'Dhaka', 'name_bn' => 'ঢাকা']);
    $district = District::factory()->for($division)->create(['name_en' => 'Dhaka', 'name_bn' => 'ঢাকা']);
    $upazila = Upazila::factory()->for($district)->create(['name_en' => 'New Market', 'name_bn' => 'নিউ মার্কেট']);

    return Area::factory()->for($upazila)->create([
        'name_en' => 'Dhanmondi', 'name_bn' => 'ধানমন্ডি', 'latitude' => 23.7461, 'longitude' => 90.3742,
    ]);
}

it('finds an area by its Bangla or English name with everything the filters need', function (): void {
    $area = dhanmondi();
    $expected = [
        'kind' => 'region', 'level' => 'area', 'division' => $area->upazila->district->division_id,
        'district' => $area->upazila->district_id, 'upazila' => $area->upazila_id, 'area' => $area->id,
        'latitude' => 23.7461, 'longitude' => 90.3742,
    ];

    $bangla = $this->getJson('/map/search?q='.urlencode('ধানমন্ডি'))->assertOk()->json('data.0');
    $english = $this->getJson('/en/map/search?q=dhanm')->assertOk()->json('data.0');

    expect($bangla)->toMatchArray([...$expected, 'name' => 'ধানমন্ডি', 'detail' => 'নিউ মার্কেট'])
        ->and($english)->toMatchArray([...$expected, 'name' => 'Dhanmondi', 'detail' => 'New Market']);
});

it('places a thana in the middle of its areas', function (): void {
    dhanmondi();

    $hit = $this->getJson('/en/map/search?q=new')->assertOk()->json('data.0');

    expect($hit)->toMatchArray(['level' => 'upazila', 'area' => null, 'latitude' => 23.7461, 'longitude' => 90.3742]);
});

it('lists verified places only and no inactive areas', function (): void {
    $verified = Place::factory()->verified()->create(['name_en' => 'Square Hospital']);
    Place::factory()->pending()->create(['name_en' => 'Square Pending']);
    Area::factory()->create(['name_en' => 'Square Area', 'is_active' => false]);

    $hits = $this->getJson('/en/map/search?q=square')->assertOk()->json('data');

    expect($hits)->toHaveCount(1)
        ->and($hits[0])->toMatchArray(['kind' => 'place', 'id' => $verified->id, 'name' => 'Square Hospital']);
});

it('answers without the outside provider first and offers addresses', function (): void {
    dhanmondi();

    $this->getJson('/en/map/search?q=dhanmondi')->assertOk()->assertJsonPath('meta.addresses', true);
    $this->getJson('/en/map/search?q=dh')->assertOk()->assertJsonPath('meta.addresses', false);
    Http::assertNothingSent();
});

it('adds roads in Bangladesh, once each, and not what we already have', function (): void {
    dhanmondi();
    Http::fake(['photon.test/*' => Http::response(['features' => [
        photonHit('Dhanmondi', 23.7465, 90.3745, ['type' => 'district']),
        photonHit('Dhanmondi Road', 23.7400, 90.3800, ['district' => 'Kalabagan']),
        photonHit('Dhanmondi Road', 23.7450, 90.3790),
        photonHit('Dhanmondi Lane', 22.5726, 88.3639, ['countrycode' => 'IN']),
        ['geometry' => null, 'properties' => ['name' => 'broken', 'countrycode' => 'BD']],
        'nonsense',
    ]])]);

    $this->getJson('/en/map/search?q=dhanmondi&addresses=1')->assertOk()->assertExactJson([
        'data' => [[
            'kind' => 'address', 'name' => 'Dhanmondi Road', 'detail' => 'Kalabagan, Dhaka', 'type' => 'road',
            'latitude' => 23.74, 'longitude' => 90.38,
        ]],
        'meta' => ['addresses' => false],
    ]);

    Http::assertSent(fn (Request $request): bool => $request['q'] === 'dhanmondi' && $request['lang'] === 'en' && filled($request['bbox']));
});

it('asks the provider once for the same text', function (): void {
    Http::fake(['photon.test/*' => Http::response(['features' => [photonHit('Mirpur Road', 23.75, 90.37)]])]);

    foreach (['mirpur road', 'Mirpur  Road '] as $text) {
        $this->getJson('/en/map/search?addresses=1&q='.urlencode($text))->assertOk()->assertJsonCount(1, 'data');
    }

    Http::assertSentCount(1);
});

it('keeps working while the provider is down and gives it a rest', function (?int $failure): void {
    dhanmondi();
    Http::fake(['photon.test/*' => $failure !== null ? Http::response('oops', $failure) : Http::failedConnection()]);

    $this->getJson('/en/map/search?q=dhanmondi&addresses=1')->assertOk()->assertJsonPath('data', []);
    $this->getJson('/en/map/search?q=dhanmondi+road&addresses=1')->assertOk()->assertJsonPath('data', []);
    $this->getJson('/en/map/search?q=dhanmondi')->assertOk()->assertJsonCount(1, 'data');

    Http::assertSentCount(1);
})->with(['server error' => 503, 'not json' => 200, 'no connection' => null]);

it('stays within the site-wide limit of the provider and still finds own areas', function (): void {
    dhanmondi();
    config(['varatiya.geocoding.max_per_minute' => 1]);
    Http::fake(['photon.test/*' => Http::response(['features' => [photonHit('Mirpur Road', 23.75, 90.37)]])]);

    $this->getJson('/en/map/search?q=mirpur&addresses=1')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/en/map/search?q=banani&addresses=1')->assertOk()->assertJsonPath('data', []);
    $this->getJson('/en/map/search?q=mirpur&addresses=1')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/en/map/search?q=dhanmondi')->assertOk()->assertJsonCount(1, 'data');
    Http::assertSentCount(1);

    // The refusal is not remembered: a minute later the same text works.
    $this->travel(61)->seconds();
    $this->getJson('/en/map/search?q=banani&addresses=1')->assertOk()->assertJsonCount(1, 'data');
});

it('never asks the provider when address search is switched off', function (): void {
    config(['varatiya.geocoding.url' => '']);

    $this->getJson('/map/search?q=mirpur')->assertOk()->assertJsonPath('meta.addresses', false);
    $this->getJson('/map/search?q=mirpur&addresses=1')->assertOk()->assertJsonPath('data', []);
    Http::assertNothingSent();
});

it('copes with odd input', function (string $query): void {
    $this->getJson('/map/search?'.$query)->assertOk()->assertJsonPath('data', []);
})->with(['', 'q=', 'q=a', 'q[]=dhaka', 'q=%25%25']);

it('closes with the map', function (): void {
    app(Settings::class)->update('map', ['enabled' => false]);

    foreach (['/map/search?q=dhaka', '/map-search/markers', '/map-search/cards/1'] as $url) {
        $this->getJson($url)->assertNotFound();
    }
});
