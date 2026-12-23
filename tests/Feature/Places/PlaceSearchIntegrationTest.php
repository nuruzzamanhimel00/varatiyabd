<?php

use App\Models\Place;
use App\Models\Property;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->withoutVite();
    $this->college = Place::factory()->at(23.7256, 90.3978)->create(['name_en' => 'Dhaka Medical College']);
});

it('keeps the map search unchanged when no landmark is chosen', function (): void {
    $this->get('/map-search')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('public/map-search')
        ->where('place', null)
        ->where('filters.lat', null)
        ->where('filters.radius', null));
});

it('centres the map search on a landmark named in the link', function (): void {
    $this->get("/map-search?place={$this->college->id}")->assertInertia(fn (AssertableInertia $page) => $page
        ->where('place.id', $this->college->id)
        ->where('place.name_en', 'Dhaka Medical College')
        ->where('filters.lat', 23.7256)
        ->where('filters.lng', 90.3978)
        ->where('filters.radius', 10)
        ->where('filters.sort', 'nearest'));
});

it('lets an explicit centre in the link win over the landmark position', function (): void {
    $this->get("/map-search?place={$this->college->id}&lat=22.3&lng=91.8&radius=5")->assertInertia(fn (AssertableInertia $page) => $page
        ->where('filters.lat', 22.3)
        ->where('filters.lng', 91.8)
        ->where('filters.radius', 5));
});

it('ignores landmarks the public may not see and bad ids', function (string $state): void {
    $place = match ($state) {
        'pending' => Place::factory()->pending()->create(),
        'hidden' => Place::factory()->hidden()->create(),
        'archived' => Place::factory()->archived()->create(),
        'missing' => null,
        default => null,
    };
    $id = $place?->id ?? ($state === 'junk' ? 'abc' : 99999);

    $this->get("/map-search?place={$id}")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('place', null)
        ->where('filters.lat', null));
})->with(['pending', 'hidden', 'archived', 'missing', 'junk']);

it('finds listings within the radius of the chosen landmark and none outside it', function (): void {
    $near = Property::factory()->approved()->create(['latitude' => 23.7300, 'longitude' => 90.4000]);
    $far = Property::factory()->approved()->create(['latitude' => 23.8700, 'longitude' => 90.4000]);

    $ids = fn (int $radius): array => collect($this->getJson("/map-search/data?lat={$this->college->latitude}&lng={$this->college->longitude}&radius={$radius}")
        ->assertOk()
        ->json('data'))->pluck('id')->all();

    expect($ids(3))->toBe([$near->id])
        ->and($ids(20))->toEqualCanonicalizing([$near->id, $far->id]);
});

it('uses the suggested landmark as the search centre end to end', function (): void {
    $near = Property::factory()->approved()->create(['latitude' => 23.7300, 'longitude' => 90.4000]);

    $suggestion = $this->getJson('/places/suggest?q=medical')->json('data.0');
    $response = $this->getJson('/map-search/data?'.http_build_query(['lat' => $suggestion['latitude'], 'lng' => $suggestion['longitude'], 'radius' => 3]));

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.id'))->toBe($near->id)
        ->and($response->json('meta.center'))->toEqual(['lat' => 23.7256, 'lng' => 90.3978]);
});
