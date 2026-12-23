<?php

use App\Models\Area;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\SavedSearch;
use App\Models\Upazila;
use App\Models\User;
use App\Services\SavedSearches\CriteriaNormalizer;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Discovery/helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
    $this->user = User::factory()->approved()->buyer()->create();
});

function saveSearch(User $user, array $criteria, array $extra = []): TestResponse
{
    return test()->actingAs($user)->postJson(route('saved-searches.store'), ['criteria' => $criteria, ...$extra]);
}

it('keeps only the whitelisted, normalised public filters', function (): void {
    $category = PropertyCategory::factory()->create();

    $response = saveSearch($this->user, [
        'category' => $category->slug,
        'min_rent' => '১০,০০০',
        'max_rent' => 15000,
        'bedrooms' => '2',
        'parking' => '1',
        'page' => 3,
        'sort' => 'rent_asc',
        'user_id' => 999,
        'evil' => '<script>',
        'radius' => 5,
    ]);

    $response->assertCreated()->assertJsonPath('status', 'created');

    // MySQL's JSON type reorders object keys, so compare without regard to key order.
    expect(SavedSearch::query()->sole()->criteria)->toEqual([
        'bedrooms' => 2,
        'category' => $category->slug,
        'max_rent' => 15000,
        'min_rent' => 10000,
        'parking' => 1,
    ]);
});

it('drops values the public page would reject', function (): void {
    saveSearch($this->user, ['bedrooms' => 2, 'category' => 'no-such-category', 'district' => 987654, 'furnishing' => 'bogus', 'min_rent' => 'abc'])
        ->assertCreated();

    expect(SavedSearch::query()->sole()->criteria)->toBe(['bedrooms' => 2]);
});

it('rejects a search with no usable filter', function (array $criteria): void {
    saveSearch($this->user, $criteria)->assertUnprocessable()->assertJsonValidationErrors('criteria');

    expect(SavedSearch::query()->count())->toBe(0);
})->with([
    'empty' => [[]],
    'only junk' => [['page' => 2, 'sort' => 'newest', 'foo' => 'bar']],
]);

it('generates a localised name from the criteria and accepts a custom one', function (): void {
    $district = District::factory()->create(['name_en' => 'Dhaka', 'name_bn' => 'ঢাকা']);
    $upazila = Upazila::factory()->create(['district_id' => $district->id, 'name_en' => 'Uttara', 'name_bn' => 'উত্তরা']);
    $area = Area::factory()->create(['upazila_id' => $upazila->id, 'name_en' => 'Sector 4', 'name_bn' => 'সেক্টর ৪']);
    $category = PropertyCategory::factory()->create(['name_en' => 'Flat', 'name_bn' => 'ফ্ল্যাট']);

    $criteria = ['category' => $category->slug, 'area' => $area->id, 'min_rent' => 10000, 'max_rent' => 15000];

    $this->actingAs($this->user)->withSession(['locale' => 'en'])->postJson('/en/saved-searches', ['criteria' => $criteria])->assertCreated();
    expect(SavedSearch::query()->sole()->name)->toBe('Flat · Sector 4 · ৳10k–15k');

    SavedSearch::query()->delete();
    $this->actingAs($this->user)->withSession(['locale' => 'bn'])->postJson('/saved-searches', ['criteria' => $criteria])->assertCreated();
    expect(SavedSearch::query()->sole()->name)->toBe('ফ্ল্যাট · সেক্টর ৪ · ৳১০ হাজার–১৫ হাজার');

    saveSearch($this->user, ['bedrooms' => 3], ['name' => '  <b>My</b> place '])->assertCreated();
    expect(SavedSearch::query()->where('criteria->bedrooms', 3)->sole()->name)->toBe('My place');
});

it('returns the existing search instead of a duplicate, whatever the key order or formatting', function (): void {
    $first = saveSearch($this->user, ['bedrooms' => 2, 'max_rent' => 20000, 'lat' => 23.81031234, 'lng' => 90.41251111, 'radius' => 5]);
    $second = saveSearch($this->user, ['radius' => '5', 'lng' => 90.41251, 'max_rent' => '২০,০০০', 'lat' => 23.81031, 'bedrooms' => '2', 'page' => 4]);

    $first->assertCreated();
    $second->assertOk()->assertJsonPath('status', 'duplicate')->assertJsonPath('saved_search.id', $first->json('saved_search.id'));

    expect(SavedSearch::query()->count())->toBe(1);
});

it('allows two accounts to save the same criteria', function (): void {
    saveSearch($this->user, ['bedrooms' => 2])->assertCreated();
    saveSearch(User::factory()->approved()->buyer()->create(), ['bedrooms' => 2])->assertCreated();

    expect(SavedSearch::query()->count())->toBe(2);
});

it('refuses the 21st saved search but still answers duplicates', function (): void {
    for ($bedrooms = 1; $bedrooms <= SavedSearch::MAX_PER_USER; $bedrooms++) {
        SavedSearch::factory()->withCriteria(['min_rent' => $bedrooms * 1000])->create(['user_id' => $this->user->id]);
    }

    saveSearch($this->user, ['bedrooms' => 2])->assertUnprocessable()->assertJsonValidationErrors('limit');
    saveSearch($this->user, ['min_rent' => 1000])->assertOk()->assertJsonPath('status', 'duplicate');

    expect(SavedSearch::query()->where('user_id', $this->user->id)->count())->toBe(20);
});

it('does not count other accounts towards the limit', function (): void {
    SavedSearch::factory()->count(SavedSearch::MAX_PER_USER)->create();

    saveSearch($this->user, ['bedrooms' => 2])->assertCreated();
});

it('blocks guests and accounts that are not approved', function (): void {
    $this->postJson(route('saved-searches.store'), ['criteria' => ['bedrooms' => 2]])->assertUnauthorized();
    $this->get(route('saved-searches.index'))->assertRedirect('/login');

    foreach ([User::factory()->pending()->create(), User::factory()->suspended()->create()] as $blocked) {
        saveSearch($blocked, ['bedrooms' => 2])->assertForbidden();
        $this->actingAs($blocked)->get(route('saved-searches.index'))->assertRedirect('/account/status');
    }

    expect(SavedSearch::query()->count())->toBe(0);
});

it('lists only the signed-in users own searches', function (): void {
    $mine = SavedSearch::factory()->create(['user_id' => $this->user->id, 'name' => 'Mine']);
    SavedSearch::factory()->create(['name' => 'Not mine']);

    $this->actingAs($this->user)->get(route('saved-searches.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/saved-searches/index')
            ->has('savedSearches', 1)
            ->where('savedSearches.0.id', $mine->id)
            ->where('savedSearches.0.name', 'Mine')
            ->where('limit', 20));
});

it('renames, toggles alerts and deletes only your own searches', function (): void {
    $search = SavedSearch::factory()->create(['user_id' => $this->user->id, 'notify' => true]);

    $this->actingAs($this->user)->patchJson(route('saved-searches.update', $search), ['name' => 'Renamed'])->assertOk();
    $this->actingAs($this->user)->patchJson(route('saved-searches.notifications', $search), ['notify' => false])->assertOk();

    expect($search->fresh()->name)->toBe('Renamed')->and($search->fresh()->notify)->toBeFalse();

    $this->actingAs($this->user)->deleteJson(route('saved-searches.destroy', $search))->assertOk();
    expect(SavedSearch::query()->count())->toBe(0);
});

it('validates the new name', function (): void {
    $search = SavedSearch::factory()->create(['user_id' => $this->user->id]);

    $this->actingAs($this->user)->patchJson(route('saved-searches.update', $search), ['name' => '  '])->assertJsonValidationErrors('name');
    $this->actingAs($this->user)->patchJson(route('saved-searches.update', $search), ['name' => str_repeat('a', 121)])->assertJsonValidationErrors('name');
});

it('answers 404 to anyone touching somebody elses saved search (IDOR)', function (): void {
    $victim = User::factory()->approved()->buyer()->create();
    $search = SavedSearch::factory()->create(['user_id' => $victim->id, 'name' => 'Private', 'notify' => true]);

    $this->actingAs($this->user)->patchJson(route('saved-searches.update', $search), ['name' => 'Hacked'])->assertNotFound();
    $this->actingAs($this->user)->patchJson(route('saved-searches.notifications', $search), ['notify' => false])->assertNotFound();
    $this->actingAs($this->user)->deleteJson(route('saved-searches.destroy', $search))->assertNotFound();
    $this->actingAs($this->user)->patchJson(route('saved-searches.update', 999999), ['name' => 'x'])->assertNotFound();

    $fresh = $search->fresh();
    expect($fresh)->not->toBeNull()->and($fresh->name)->toBe('Private')->and($fresh->notify)->toBeTrue();
});

it('blocks guests from changing saved searches', function (): void {
    $search = SavedSearch::factory()->create();

    $this->patchJson(route('saved-searches.update', $search), ['name' => 'x'])->assertUnauthorized();
    $this->patchJson(route('saved-searches.notifications', $search), ['notify' => false])->assertUnauthorized();
    $this->deleteJson(route('saved-searches.destroy', $search))->assertUnauthorized();
});

it('starts counting from now when alerts are switched back on', function (): void {
    $search = SavedSearch::factory()->create(['user_id' => $this->user->id, 'notify' => false, 'last_checked_at' => now()->subWeek()]);

    $this->actingAs($this->user)->patchJson(route('saved-searches.notifications', $search), ['notify' => true])->assertOk();

    expect($search->fresh()->last_checked_at->greaterThan(now()->subMinute()))->toBeTrue();
});

it('opens a link that gives the same results as the filters it was saved from', function (): void {
    $category = PropertyCategory::factory()->create();
    $match = publicListing(['category_id' => $category->id, 'bedrooms' => 2, 'monthly_rent' => 12000, 'latitude' => 23.8100, 'longitude' => 90.4100]);
    publicListing(['category_id' => $category->id, 'bedrooms' => 3, 'monthly_rent' => 12000, 'latitude' => 23.8100, 'longitude' => 90.4100]);
    publicListing(['category_id' => $category->id, 'bedrooms' => 2, 'monthly_rent' => 50000, 'latitude' => 23.8100, 'longitude' => 90.4100]);
    publicListing(['category_id' => $category->id, 'bedrooms' => 2, 'monthly_rent' => 12000, 'latitude' => 24.9, 'longitude' => 91.9]);

    $live = ['category' => $category->slug, 'bedrooms' => 2, 'max_rent' => '15,000', 'lat' => 23.8103123, 'lng' => 90.4125123, 'radius' => 5, 'sort' => 'nearest', 'page' => 2];

    saveSearch($this->user, $live)->assertCreated();
    $saved = SavedSearch::query()->sole();

    $live['page'] = 1;
    $original = listedIds($this->get('/properties?'.http_build_query($live)));
    $replayed = listedIds($this->get($saved->path()));

    expect($original)->toBe([$match->id])->and($replayed)->toBe($original)
        ->and($saved->path())->toStartWith('/properties?');

    $this->actingAs($this->user)->get(route('saved-searches.index'))
        ->assertInertia(fn (Assert $page) => $page->where('savedSearches.0.open_url', $saved->path()));
});

it('reuses the map page for searches saved from the map', function (): void {
    saveSearch($this->user, ['lat' => 23.81, 'lng' => 90.41, 'radius' => 5], ['source' => 'map'])->assertCreated();

    expect(SavedSearch::query()->sole()->path())->toStartWith('/map-search?');
});

it('hashes criteria independently of key order', function (): void {
    expect(CriteriaNormalizer::hash(['a' => 1, 'b' => 2]))->toBe(CriteriaNormalizer::hash(['b' => 2, 'a' => 1]));
});

it('serves the English routes too', function (): void {
    $this->actingAs($this->user)->get('/en/my-saved-searches')->assertOk();
    $this->actingAs($this->user)->postJson('/en/saved-searches', ['criteria' => ['bedrooms' => 2]])->assertCreated();
    expect(Property::query()->count())->toBe(0);
});
