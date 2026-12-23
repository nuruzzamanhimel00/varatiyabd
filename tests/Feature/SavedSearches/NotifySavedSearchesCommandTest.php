<?php

use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\SavedSearch;
use App\Models\User;
use App\Notifications\SavedSearchDigest;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/../Discovery/helpers.php';

beforeEach(function (): void {
    Notification::fake();
    $this->user = User::factory()->approved()->buyer()->create();
});

function dueSearch(User $user, array $criteria = ['bedrooms' => 2], array $attributes = []): SavedSearch
{
    return SavedSearch::factory()->withCriteria($criteria)->create([
        'user_id' => $user->id,
        'created_at' => now()->subDay(),
        ...$attributes,
    ]);
}

function freshListing(array $attributes = []): Property
{
    return publicListing(['bedrooms' => 2, 'published_at' => now()->subHour(), ...$attributes]);
}

it('sends nothing when there are no new matches', function (): void {
    $search = dueSearch($this->user);
    freshListing(['bedrooms' => 3]);
    freshListing(['published_at' => now()->subDays(3)]);

    $this->artisan('saved-searches:notify')->assertSuccessful();

    Notification::assertNothingSent();
    expect($search->fresh()->last_notified_at)->toBeNull()
        ->and($search->fresh()->last_checked_at)->not->toBeNull();
});

it('sends exactly one digest with the count, newest titles and a link', function (): void {
    $search = dueSearch($this->user, ['bedrooms' => 2], ['name' => 'My 2 bed']);

    foreach (range(1, 5) as $index) {
        freshListing(['title' => "Flat {$index}", 'published_at' => now()->subMinutes(10 * $index)]);
    }

    $this->artisan('saved-searches:notify')->assertSuccessful();

    Notification::assertSentToTimes($this->user, SavedSearchDigest::class, 1);
    Notification::assertSentTo($this->user, SavedSearchDigest::class, function (SavedSearchDigest $digest) use ($search): bool {
        return $digest->count === 5
            && $digest->searchName === 'My 2 bed'
            && $digest->titles === ['Flat 1', 'Flat 2', 'Flat 3']
            && $digest->path === '/properties?bedrooms=2'
            && $digest->savedSearchId === $search->id
            && $digest->via($this->user) === ['database', 'mail'];
    });
    expect($search->fresh()->last_notified_at)->not->toBeNull();
});

it('only counts listings published since the last check and never twice', function (): void {
    $search = dueSearch($this->user, attributes: ['last_checked_at' => now()->subHours(3), 'last_notified_at' => now()->subHours(8)]);
    freshListing(['published_at' => now()->subHours(5)]);
    freshListing(['title' => 'Inside the window', 'published_at' => now()->subHours(2)]);

    $this->artisan('saved-searches:notify')->assertSuccessful();

    Notification::assertSentTo($this->user, SavedSearchDigest::class, fn (SavedSearchDigest $digest): bool => $digest->count === 1 && $digest->titles === ['Inside the window']);

    $this->travel(7)->hours();
    $this->artisan('saved-searches:notify')->assertSuccessful();

    Notification::assertSentToTimes($this->user, SavedSearchDigest::class, 1);
    expect($search->fresh()->last_checked_at->greaterThan(now()->subMinute()))->toBeTrue();
});

it('does not announce listings that were live before the search was saved', function (): void {
    freshListing(['published_at' => now()->subDays(2)]);
    $search = dueSearch($this->user, attributes: ['created_at' => now()->subHour()]);

    $this->artisan('saved-searches:notify')->assertSuccessful();

    Notification::assertNothingSent();
    expect($search->fresh()->last_notified_at)->toBeNull();
});

it('sends at most one digest per saved search every six hours and then catches up', function (): void {
    $search = dueSearch($this->user);
    freshListing();

    $this->artisan('saved-searches:notify')->assertSuccessful();
    Notification::assertSentToTimes($this->user, SavedSearchDigest::class, 1);

    $this->travel(2)->hours();
    freshListing(['published_at' => now()->subMinutes(5)]);
    $this->artisan('saved-searches:notify')->assertSuccessful();
    Notification::assertSentToTimes($this->user, SavedSearchDigest::class, 1);

    $this->travel(5)->hours();
    $this->artisan('saved-searches:notify')->assertSuccessful();

    Notification::assertSentToTimes($this->user, SavedSearchDigest::class, 2);
    Notification::assertSentTo($this->user, SavedSearchDigest::class, fn (SavedSearchDigest $digest): bool => $digest->count === 1 && $search->fresh()->last_notified_at !== null);
});

it('skips searches with alerts switched off', function (): void {
    dueSearch($this->user, attributes: ['notify' => false]);
    freshListing();

    $this->artisan('saved-searches:notify')->assertSuccessful();

    Notification::assertNothingSent();
});

it('skips users who are not approved', function (string $state): void {
    $user = User::factory()->{$state}()->create();
    $search = dueSearch($user);
    freshListing();

    $this->artisan('saved-searches:notify')->assertSuccessful();

    Notification::assertNotSentTo($user, SavedSearchDigest::class);
    expect($search->fresh()->last_notified_at)->toBeNull();
})->with(['pending', 'suspended', 'rejected', 'blocked']);

it('only counts publicly visible listings', function (): void {
    dueSearch($this->user);
    freshListing(['expires_at' => now()->subDay()]);
    Property::factory()->pending()->create(['bedrooms' => 2, 'published_at' => now()->subHour()]);
    Property::factory()->approved()->create([
        'bedrooms' => 2,
        'published_at' => now()->subHour(),
        'user_id' => User::factory()->suspended()->seller(),
    ]);
    tap(freshListing())->delete();

    $this->artisan('saved-searches:notify')->assertSuccessful();

    Notification::assertNothingSent();
});

it('runs the same filters as the public page, including location radius and category', function (): void {
    $category = PropertyCategory::factory()->create();
    dueSearch($this->user, ['category' => $category->slug, 'lat' => 23.81, 'lng' => 90.41, 'radius' => 5, 'max_rent' => 20000]);

    freshListing(['category_id' => $category->id, 'monthly_rent' => 15000, 'latitude' => 23.8105, 'longitude' => 90.4105, 'title' => 'Match']);
    freshListing(['category_id' => $category->id, 'monthly_rent' => 15000, 'latitude' => 24.9, 'longitude' => 91.9]);
    freshListing(['monthly_rent' => 15000, 'latitude' => 23.8105, 'longitude' => 90.4105]);
    freshListing(['category_id' => $category->id, 'monthly_rent' => 25000, 'latitude' => 23.8105, 'longitude' => 90.4105]);

    $this->artisan('saved-searches:notify')->assertSuccessful();

    Notification::assertSentTo($this->user, SavedSearchDigest::class, fn (SavedSearchDigest $digest): bool => $digest->count === 1 && $digest->titles === ['Match']);
});

it('stores a digest the notification centre can render', function (): void {
    $digest = new SavedSearchDigest(7, 'Flat · Uttara', 4, ['A', 'B', 'C'], '/properties?bedrooms=2');

    expect($digest->toArray($this->user))->toMatchArray([
        'type' => 'saved_search.digest',
        'title_key' => 'notifications.saved_search.digest.title',
        'body_key' => 'notifications.saved_search.digest.body',
        'url' => '/properties?bedrooms=2',
        'params' => ['saved_search_id' => 7, 'name' => 'Flat · Uttara', 'count' => 4, 'titles' => 'A, B, C'],
    ]);

    $mail = $digest->toMail($this->user);
    expect($mail->subject)->toContain('Flat · Uttara')
        ->and($mail->actionUrl)->toBe(url('/properties?bedrooms=2'))
        ->and(unserialize(serialize($digest)))->toBeInstanceOf(SavedSearchDigest::class);
});

it('is scheduled hourly', function (): void {
    $event = collect(app(Schedule::class)->events())->first(fn ($event): bool => str_contains((string) $event->command, 'saved-searches:notify'));

    expect($event)->not->toBeNull()->and($event->expression)->toBe('0 * * * *');
});
