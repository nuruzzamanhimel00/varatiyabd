<?php

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Discovery/helpers.php';

/** @return list<int> */
function markerIds(string $query = ''): array
{
    return array_column(test()->getJson('/map-search/markers'.$query)->assertOk()->json('data'), 'id');
}

it('sends only what a marker needs', function (): void {
    $category = PropertyCategory::factory()->create(['slug' => 'residential']);
    $flat = PropertySubcategory::factory()->for($category, 'category')->create(['slug' => 'flat-apartment']);
    $listing = publicListing([
        'latitude' => 23.78, 'longitude' => 90.41, 'monthly_rent' => 15000,
        'category_id' => $category->id, 'subcategory_id' => $flat->id, 'contact_phone' => '01711223344',
    ]);

    $response = $this->getJson('/map-search/markers?lat=23.78&lng=90.41&radius=5')->assertOk();

    expect($response->json())->toBe([
        'data' => [['id' => $listing->id, 'lat' => 23.78, 'lng' => 90.41, 'rent' => 15000, 'type' => 'flat']],
        'meta' => ['total' => 1, 'limit' => 2000, 'truncated' => false],
    ]);
});

it('gives the list and the map the same listings in the same order', function (string $query): void {
    $category = PropertyCategory::factory()->create(['slug' => 'office']);

    foreach (range(1, 40) as $index) {
        Property::factory()->approved()->create([
            'latitude' => 23.80 + $index * 0.004, 'longitude' => 90.40,
            'monthly_rent' => 5000 + $index * 500,
            ...($index % 2 === 0 ? ['category_id' => $category->id, 'subcategory_id' => null] : []),
        ]);
    }

    Property::factory()->approved()->create(['latitude' => null, 'longitude' => null]);

    $first = $this->getJson("/map-search/data?{$query}&page=1")->assertOk();
    $listed = array_column($first->json('data'), 'id');

    foreach (range(2, max(2, $first->json('meta.last_page'))) as $page) {
        $listed = [...$listed, ...array_column($this->getJson("/map-search/data?{$query}&page={$page}")->json('data'), 'id')];
    }

    $markers = $this->getJson("/map-search/markers?{$query}")->assertOk();

    expect(array_column($markers->json('data'), 'id'))->toBe($listed)->not->toBeEmpty()
        ->and($markers->json('meta.total'))->toBe($first->json('meta.total'))->toBe(count($listed));
})->with([
    'lat=23.8&lng=90.4&radius=1', 'lat=23.8&lng=90.4&radius=3', 'lat=23.8&lng=90.4&radius=5',
    'lat=23.8&lng=90.4&radius=10', 'lat=23.8&lng=90.4&radius=15', 'lat=23.8&lng=90.4&radius=20',
    'lat=23.8&lng=90.4&radius=30', 'category=office', 'min_rent=10000&max_rent=20000',
    'lat=23.8&lng=90.4&radius=10&category=office&min_rent=10000&max_rent=20000',
    'bounds=23.81,90.3,23.90,90.5', 'sort=rent_asc',
]);

it('never shows a listing the public may not see', function (): void {
    $visible = publicListing(['latitude' => 23.78, 'longitude' => 90.41]);
    $place = ['latitude' => 23.78, 'longitude' => 90.41];
    $hidden = [
        publicListing([...$place, 'status' => PropertyStatus::Rented]),
        publicListing([...$place, 'status' => PropertyStatus::Pending]),
        publicListing([...$place, 'expires_at' => now()->subDay()]),
        publicListing([...$place, 'user_id' => User::factory()->suspended()]),
    ];
    $deleted = publicListing($place);
    $deleted->delete();

    expect(markerIds())->toBe([$visible->id]);

    foreach ([...$hidden, $deleted] as $listing) {
        $this->getJson("/map-search/cards/{$listing->id}")->assertNotFound();
    }
});

it('sends the card of one listing without contact details', function (): void {
    $listing = publicListing(['latitude' => 23.78, 'longitude' => 90.41, 'contact_phone' => '01711223344']);

    $response = $this->getJson("/map-search/cards/{$listing->id}")->assertOk()
        ->assertJsonPath('data.id', $listing->id)
        ->assertJsonPath('data.monthly_rent', $listing->monthly_rent)
        ->assertJsonPath('data.favourited', false);

    expect($response->getContent())->not->toContain('01711223344');
    $this->getJson('/map-search/cards/999999')->assertNotFound();
});

it('needs the same few queries for any number of markers', function (): void {
    Property::factory()->approved()->nearDhaka()->count(12)->create();
    DB::enableQueryLog();
    $this->getJson('/map-search/markers')->assertOk()->assertJsonPath('meta.total', 12);

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(5);
});

it('rejects bad parameters and lets the browser reuse an answer briefly', function (): void {
    $this->getJson('/map-search/markers?lat=200&lng=90')->assertJsonValidationErrors('lat');
    $this->getJson('/map-search/markers?bounds=nonsense')->assertJsonValidationErrors('bounds');

    expect($this->getJson('/map-search/markers')->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=30');
});

it('searches a circle, not the square around it', function (): void {
    $edge = publicListing(['latitude' => 23.874 + 0.089, 'longitude' => 90.41]);
    // 11.2 km away, yet inside the 10 km square.
    publicListing(['latitude' => 23.78598, 'longitude' => 90.35636]);

    expect(markerIds('?lat=23.874&lng=90.41&radius=10'))->toBe([$edge->id])
        ->and($this->getJson('/map-search/data?lat=23.874&lng=90.41&radius=10')->json('meta.total'))->toBe(1);
});
