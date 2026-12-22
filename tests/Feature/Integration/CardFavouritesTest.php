<?php

use App\Http\Resources\Public\PropertyCardResource;
use App\Models\Favourite;
use App\Models\Property;
use App\Models\User;
use App\Services\PropertySearch;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Discovery/helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
});

/**
 * Number of queries a GET triggers, and how many of them touch `favourites`.
 *
 * @return array{total: int, favourites: int}
 */
function integrationQueryCounts(string $url, ?User $user, bool $json = false): array
{
    $test = test();
    $send = function () use ($test, $url, $user, $json): void {
        $response = $user === null ? $test : $test->actingAs($user);
        ($json ? $response->getJson($url) : $response->get($url))->assertOk();
    };

    // Warm the reference-data caches so the counted request is the steady state.
    $send();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $send();

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    return [
        'total' => count($queries),
        'favourites' => count(array_filter($queries, fn (array $query): bool => str_contains(str_replace('`', '"', (string) $query['query']), 'from "favourites"'))),
    ];
}

function integrationNearbyListings(int $count): void
{
    for ($i = 0; $i < $count; $i++) {
        publicListing(['latitude' => 23.78 + $i / 10000, 'longitude' => 90.41]);
    }
}

it('marks the signed-in users favourites on every card source, and nobody elses', function (): void {
    integrationNearbyListings(3);
    $buyer = User::factory()->approved()->buyer()->create();
    $other = User::factory()->approved()->buyer()->create();
    [$first, $second, $third] = Property::query()->orderBy('id')->get()->all();
    Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $first->id]);
    Favourite::factory()->create(['user_id' => $other->id, 'property_id' => $second->id]);

    $flags = fn (array $cards): array => collect($cards)->pluck('favourited', 'id')->sortKeys()->all();
    $expected = [$first->id => true, $second->id => false, $third->id => false];

    $list = $this->actingAs($buyer)->get('/properties');
    expect($flags($list->inertiaProps('properties.data')))->toBe($expected);

    $home = $this->actingAs($buyer)->get('/');
    expect($flags($home->inertiaProps('latest')))->toBe($expected);

    $category = $this->actingAs($buyer)->get("/category/{$first->category->slug}");
    $category->assertOk();
    expect($flags($category->inertiaProps('properties.data'))[$first->id])->toBeTrue();

    $map = $this->actingAs($buyer)->getJson('/map-search/data?lat=23.78&lng=90.41&radius=10');
    expect($flags($map->json('data')))->toBe($expected);

    $details = $this->actingAs($buyer)->get("/properties/{$second->id}-{$second->slug}");
    expect($flags($details->inertiaProps('nearby')))->toBe([$first->id => true, $third->id => false]);
});

it('shows every card as not favourited to guests, without querying favourites', function (): void {
    integrationNearbyListings(2);

    $response = $this->get('/properties');

    expect(collect($response->inertiaProps('properties.data'))->pluck('favourited')->all())->toBe([false, false]);
    expect(integrationQueryCounts('/properties', null)['favourites'])->toBe(0);
    expect(integrationQueryCounts('/', null)['favourites'])->toBe(0);
});

it('looks favourites up with ONE query per page, however many cards it shows', function (string $url, bool $json): void {
    $buyer = User::factory()->approved()->buyer()->create();
    integrationNearbyListings(2);
    Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => Property::query()->value('id')]);

    $few = integrationQueryCounts($url, $buyer, $json);

    integrationNearbyListings(6);
    $many = integrationQueryCounts($url, $buyer, $json);

    expect($few['favourites'])->toBe(1)
        ->and($many['favourites'])->toBe(1)
        ->and($many['total'])->toBe($few['total']);
})->with([
    'list' => ['/properties', false],
    'home' => ['/', false],
    'map data' => ['/map-search/data?lat=23.78&lng=90.41&radius=10', true],
]);

it('keeps the details page query count stable as nearby cards grow', function (): void {
    $buyer = User::factory()->approved()->buyer()->create();
    integrationNearbyListings(2);
    $property = Property::query()->orderBy('id')->firstOrFail();
    $url = "/properties/{$property->id}-{$property->slug}";

    $few = integrationQueryCounts($url, $buyer);

    integrationNearbyListings(4);
    $many = integrationQueryCounts($url, $buyer);

    expect($many['total'])->toBe($few['total'])
        ->and($many['favourites'])->toBe(2);
});

it('builds favourites page cards with the same resource as every other list', function (): void {
    $buyer = User::factory()->approved()->buyer()->create();
    $property = publicListing();
    Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $property->id]);

    $response = $this->actingAs($buyer)->get(route('favourites.index'));

    $expected = PropertyCardResource::make($property->load(app(PropertySearch::class)->cardRelations()))
        ->favourited()
        ->resolve(request());

    $response
        ->assertInertia(fn (Assert $page) => $page
            ->where('favourites.data.0.property', $expected)
            ->where('favourites.data.0.property.slug', "{$property->id}-{$property->slug}")
            ->where('favourites.data.0.property.favourited', true));
});

it('keeps the favourites page query count stable as it fills up', function (): void {
    $buyer = User::factory()->approved()->buyer()->create();

    foreach (publicListingsFor(2) as $property) {
        Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $property->id]);
    }

    $few = integrationQueryCounts('/my-favorites', $buyer);

    foreach (publicListingsFor(6) as $property) {
        Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $property->id]);
    }

    $many = integrationQueryCounts('/my-favorites', $buyer);

    expect($many['total'])->toBe($few['total']);
});

/**
 * @return list<Property>
 */
function publicListingsFor(int $count): array
{
    return array_map(fn (): Property => publicListing(), range(1, $count));
}
