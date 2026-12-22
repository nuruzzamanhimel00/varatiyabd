<?php

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();
});

/**
 * Listings that must never be public. Each closure returns the hidden listing.
 *
 * @return array<string, Closure(): Property>
 */
function hiddenListings(): array
{
    $at = fn (float $lat = 23.81, float $lng = 90.41): array => ['latitude' => $lat, 'longitude' => $lng];

    return [
        'draft' => fn () => Property::factory()->draft()->create($at()),
        'pending' => fn () => Property::factory()->pending()->create($at()),
        'rejected' => fn () => Property::factory()->rejected()->create($at()),
        'unavailable' => fn () => Property::factory()->approved()->create([...$at(), 'status' => PropertyStatus::Unavailable]),
        'archived' => fn () => Property::factory()->approved()->create([...$at(), 'status' => PropertyStatus::Archived]),
        'changes requested' => fn () => Property::factory()->approved()->create([...$at(), 'status' => PropertyStatus::ChangesRequested]),
        'expired status' => fn () => Property::factory()->expired()->create($at()),
        'approved but past expiry' => fn () => Property::factory()->lapsed()->create($at()),
        'owner suspended' => fn () => Property::factory()->approved()->create([...$at(), 'user_id' => User::factory()->suspended()->seller()]),
        'owner blocked' => fn () => Property::factory()->approved()->create([...$at(), 'user_id' => User::factory()->blocked()->seller()]),
        'owner pending' => fn () => Property::factory()->approved()->create([...$at(), 'user_id' => User::factory()->pending()->seller()]),
        'soft deleted' => fn () => tap(Property::factory()->approved()->create($at()), fn (Property $property) => $property->delete()),
    ];
}

it('never lists, maps or shows hidden listings', function (string $name) {
    $visible = publicListing(['latitude' => 23.81, 'longitude' => 90.41]);
    $hidden = hiddenListings()[$name]();

    $list = $this->get('/properties');
    expect(listedIds($list))->toBe([$visible->id]);

    $map = $this->getJson('/map-search/data?lat=23.81&lng=90.41&radius=10')->assertOk();
    expect(array_column($map->json('data'), 'id'))->toBe([$visible->id]);

    $this->get("/properties/{$hidden->id}-{$hidden->slug}")->assertNotFound();
    $this->get("/properties/{$hidden->id}")->assertNotFound();

    $page = $this->get("/properties/{$visible->id}-{$visible->slug}")->assertOk();
    expect(array_column($page->inertiaProps('nearby'), 'id'))->not->toContain($hidden->id);
})->with(fn () => array_keys(hiddenListings()));

it('keeps hidden listings out of landing pages and keyword search', function () {
    $hidden = Property::factory()->pending()->create(['title' => 'Secret flat']);
    $visible = publicListing(['title' => 'Secret garden flat', 'category_id' => $hidden->category_id]);

    expect(listedIds($this->get('/properties?q=Secret')))->toBe([$visible->id]);

    $category = $hidden->category;
    expect(listedIds($this->get("/category/{$category->slug}")))->toBe([$visible->id]);
});

it('shows a rented listing with a rented flag, noindex and no structured data', function () {
    $rented = Property::factory()->rented()->withImages(1)->create();

    $response = $this->get("/properties/{$rented->id}-{$rented->slug}")->assertOk();

    expect($response->inertiaProps('property.is_rented'))->toBeTrue()
        ->and($response->inertiaProps('seo.robots'))->toBe('noindex,follow')
        ->and($response->inertiaProps('seo.json_ld'))->toBeNull();

    expect(listedIds($this->get('/properties')))->toBe([]);
});

it('hides a rented listing whose owner is no longer approved', function () {
    $rented = Property::factory()->rented()->create(['user_id' => User::factory()->suspended()->seller()]);

    $this->get("/properties/{$rented->id}-{$rented->slug}")->assertNotFound();
});

it('treats an unexpired approved listing without an expiry date as visible', function () {
    $listing = publicListing(['expires_at' => null]);

    expect(listedIds($this->get('/properties')))->toBe([$listing->id]);
});

it('returns 404 for unknown and malformed identifiers', function (string $segment) {
    $this->get("/properties/{$segment}")->assertNotFound();
})->with(['999999', '999999-nothing', 'abc', '12abc', '0']);

it('stops showing a listing the moment its owner is suspended', function () {
    $listing = publicListing();
    $this->get("/properties/{$listing->id}-{$listing->slug}")->assertOk();

    DB::table('users')->where('id', $listing->user_id)->update(['status' => 'suspended']);

    $this->get("/properties/{$listing->id}-{$listing->slug}")->assertNotFound();
    expect(listedIds($this->get('/properties')))->toBe([]);
});
