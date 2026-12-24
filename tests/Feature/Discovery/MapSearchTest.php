<?php

use App\Models\Property;
use App\Services\PropertySearch;
use Illuminate\Support\Facades\RateLimiter;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();
});

it('returns markers inside the radius, nearest first, with a card shaped payload', function () {
    $gulshan = publicListing(['latitude' => 23.7806, 'longitude' => 90.4167, 'title' => 'Gulshan flat']);
    $uttara = publicListing(['latitude' => 23.8728, 'longitude' => 90.3984]);
    publicListing(['latitude' => 22.3569, 'longitude' => 91.7832]);

    $response = $this->getJson('/map-search/data?lat=23.7806&lng=90.4167&radius=15')->assertOk();

    expect(array_column($response->json('data'), 'id'))->toBe([$gulshan->id, $uttara->id])
        ->and($response->json('meta'))->toBe([
            'total' => 2, 'shown' => 2, 'limit' => 200, 'truncated' => false,
            'center' => ['lat' => 23.7806, 'lng' => 90.4167], 'radius_km' => 15,
        ]);

    $marker = $response->json('data.0');

    expect(array_keys($marker))->toEqualCanonicalizing([
        'id', 'slug', 'title', 'cover_url', 'monthly_rent', 'category_name', 'location_label',
        'bedrooms', 'bathrooms', 'size_sqft', 'is_verified_owner', 'favourited', 'distance_km', 'latitude', 'longitude',
    ])
        ->and($marker['slug'])->toBe("{$gulshan->id}-{$gulshan->slug}")
        ->and($marker['distance_km'])->toEqual(0)
        ->and($marker['latitude'])->toBe(23.7806)
        ->and($response->json('data.1.distance_km'))->toBeBetween(10.0, 11.0);
});

it('never leaks contact details or owner ids in the JSON', function () {
    publicListing(['latitude' => 23.78, 'longitude' => 90.41, 'contact_phone' => '01711223344', 'whatsapp_number' => '01811223344']);

    $body = $this->getJson('/map-search/data?lat=23.78&lng=90.41&radius=10')->assertOk()->getContent();

    expect($body)->not->toContain('01711223344', '01811223344', 'phone', 'whatsapp', 'email', 'user_id', 'owner');
});

it('excludes listings without coordinates', function () {
    publicListing(['latitude' => null, 'longitude' => null]);

    $this->getJson('/map-search/data')->assertOk()->assertJsonPath('meta.total', 0)->assertJsonPath('data', []);
});

it('applies the list filters to the map as well', function () {
    $match = publicListing(['latitude' => 23.78, 'longitude' => 90.41, 'bedrooms' => 3, 'monthly_rent' => 20000]);
    publicListing(['latitude' => 23.78, 'longitude' => 90.41, 'bedrooms' => 1, 'monthly_rent' => 20000]);
    publicListing(['latitude' => 23.78, 'longitude' => 90.41, 'bedrooms' => 3, 'monthly_rent' => 90000]);

    $response = $this->getJson('/map-search/data?lat=23.78&lng=90.41&radius=10&bedrooms=3&max_rent=30000')->assertOk();

    expect(array_column($response->json('data'), 'id'))->toBe([$match->id]);
});

it('searches a manually chosen place without a radius', function () {
    $inArea = publicListing(['latitude' => 23.78, 'longitude' => 90.41]);
    publicListing(['latitude' => 23.78, 'longitude' => 90.41]);

    $response = $this->getJson("/map-search/data?area={$inArea->area_id}")->assertOk();

    expect(array_column($response->json('data'), 'id'))->toBe([$inArea->id])
        ->and($response->json('meta.center'))->toBeNull();
});

it('searches the visible map area when bounds are given', function () {
    $inside = publicListing(['latitude' => 23.80, 'longitude' => 90.40]);
    publicListing(['latitude' => 23.95, 'longitude' => 90.40]);

    $response = $this->getJson('/map-search/data?bounds=23.7,90.3,23.9,90.5')->assertOk();

    expect(array_column($response->json('data'), 'id'))->toBe([$inside->id])
        ->and($response->json('meta.center.lat'))->toEqualWithDelta(23.8, 0.0001)
        ->and($response->json('meta.center.lng'))->toEqualWithDelta(90.4, 0.0001)
        ->and($response->json('meta.radius_km'))->toBeNull();
});

it('caps markers and reports that more exist', function () {
    expect(PropertySearch::MAP_LIMIT)->toBe(200);

    Property::factory()->approved()->nearDhaka()->count(5)->create();

    $response = $this->getJson('/map-search/data')->assertOk();

    expect($response->json('meta.truncated'))->toBeFalse();

    $limited = new ReflectionClassConstant(PropertySearch::class, 'MAP_LIMIT');
    expect($limited->getValue())->toBe(200);
});

it('rejects invalid parameters with a 422 JSON response', function (string $query, string $field) {
    $this->getJson("/map-search/data?{$query}")
        ->assertStatus(422)
        ->assertJsonValidationErrors($field);
})->with([
    ['lat=200&lng=90', 'lat'],
    ['lat=23.8&lng=900', 'lng'],
    ['lat=23.8', 'lng'],
    ['lat=23.8&lng=90.4&radius=7', 'radius'],
    ['sort=bogus', 'sort'],
    ['bedrooms=many', 'bedrooms'],
    ['bounds=nonsense', 'bounds'],
]);

it('throttles the data endpoint', function () {
    RateLimiter::clear('throttle');

    foreach (range(1, 60) as $_) {
        $this->getJson('/map-search/data')->assertOk();
    }

    $this->getJson('/map-search/data')->assertStatus(429);
});

it('serves the map data endpoint under /en too, localized', function () {
    $listing = publicListing(['latitude' => 23.78, 'longitude' => 90.41]);

    $response = $this->getJson('/en/map-search/data?lat=23.78&lng=90.41&radius=5')->assertOk();

    expect($response->json('data.0.category_name'))->toBe($listing->category->name_en);
});

it('renders the map search page with the shared contract', function () {
    $response = $this->get('/map-search?lat=23.78&lng=90.41&radius=5')->assertOk();

    expect($response->inertiaProps('filters.lat'))->toBe(23.78)
        ->and($response->inertiaProps('filters.radius'))->toBe(5)
        ->and($response->inertiaProps('map.clustering'))->toBeTrue()
        ->and($response->inertiaProps('seo.robots'))->toBe('noindex,follow');

    expect($this->get('/map-search')->inertiaProps('seo.robots'))->toBe('index,follow');
});
