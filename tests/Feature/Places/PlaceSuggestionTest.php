<?php

use App\Enums\PlaceSource;
use App\Enums\PlaceStatus;
use App\Models\ActivityLog;
use App\Models\Place;
use App\Models\User;
use App\Notifications\PlaceSuggested;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->withoutVite();
    $this->user = User::factory()->approved()->buyer()->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function suggestionPayload(array $overrides = []): array
{
    return array_replace([
        'name_bn' => 'বাংলাদেশ ব্যাংক',
        'name_en' => 'Bangladesh Bank',
        'category' => 'bank',
        'address' => 'Motijheel, Dhaka',
        'latitude' => '23.7330',
        'longitude' => '90.4170',
        'note' => 'Main head office building.',
    ], $overrides);
}

it('keeps the suggestion pages away from guests', function (): void {
    $place = Place::factory()->suggestedBy($this->user)->create();

    $this->get('/my-places')->assertRedirect('/login');
    $this->get('/my-places/create')->assertRedirect('/login');
    $this->post('/my-places', suggestionPayload())->assertRedirect('/login');
    $this->delete("/my-places/{$place->id}")->assertRedirect('/login');

    expect(Place::query()->count())->toBe(1);
});

it('sends accounts that are not approved to the status page', function (): void {
    $pending = User::factory()->pending()->buyer()->create();

    $this->actingAs($pending)->get('/my-places/create')->assertRedirect('/account/status');
    $this->actingAs($pending)->post('/my-places', suggestionPayload())->assertRedirect('/account/status');

    expect(Place::query()->count())->toBe(0);
});

it('lets any approved account, even without a role, suggest a place', function (): void {
    $roleless = User::factory()->approved()->create();

    $this->actingAs($roleless)->get('/my-places/create')->assertOk();
    $this->actingAs($roleless)->post('/my-places', suggestionPayload())->assertRedirect('/my-places');
});

it('stores a pending user-submitted place, logs it and tells the admins', function (): void {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $suspendedAdmin = User::factory()->admin()->suspended()->create();

    $this->actingAs($this->user)->post('/my-places', suggestionPayload())
        ->assertRedirect('/my-places')
        ->assertSessionHas('success');

    $place = Place::query()->firstOrFail();

    expect($place->status)->toBe(PlaceStatus::Pending)
        ->and($place->source)->toBe(PlaceSource::UserSubmitted)
        ->and($place->submitted_by)->toBe($this->user->id)
        ->and($place->submitter_note)->toBe('Main head office building.')
        ->and($place->is_public)->toBeTrue()
        ->and($place->verified_by)->toBeNull()
        ->and(Place::query()->publiclyVisible()->count())->toBe(0)
        ->and(ActivityLog::query()->where('action', 'place.suggested')->where('user_id', $this->user->id)->where('subject_id', $place->id)->exists())->toBeTrue();

    Notification::assertSentTo($admin, PlaceSuggested::class, fn (PlaceSuggested $notification): bool => $notification->placeId === $place->id
        && $notification->type() === 'place.suggested'
        && $notification->via($admin) === ['database']);
    Notification::assertNotSentTo($suspendedAdmin, PlaceSuggested::class);
    Notification::assertNotSentTo($this->user, PlaceSuggested::class);
});

it('stores the admin notification without leaking the submitter', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($this->user)->post('/my-places', suggestionPayload());

    $data = $admin->notifications()->firstOrFail()->data;
    $place = Place::query()->firstOrFail();

    expect($data['type'])->toBe('place.suggested')
        ->and($data['url'])->toBe("/admin/places/{$place->id}/edit")
        ->and(json_encode($data))->not->toContain($this->user->email);
});

it('validates the suggestion', function (array $overrides, array|string $errors): void {
    $this->actingAs($this->user)->post('/my-places', suggestionPayload($overrides))->assertSessionHasErrors($errors);

    expect(Place::query()->count())->toBe(0);
})->with([
    'no name' => [['name_bn' => '', 'name_en' => ''], ['name_bn', 'name_en']],
    'no category' => [['category' => ''], 'category'],
    'unknown category' => [['category' => 'castle'], 'category'],
    'no coordinates' => [['latitude' => '', 'longitude' => ''], ['latitude', 'longitude']],
    'outside Bangladesh' => [['latitude' => '35.0'], 'latitude'],
    'longitude outside' => [['longitude' => '10'], 'longitude'],
    'long note' => [['note' => str_repeat('a', 501)], 'note'],
]);

it('refuses a place that is already listed or waiting nearby', function (): void {
    Place::factory()->at(23.7330, 90.4170)->create(['name_en' => 'Bangladesh Bank', 'name_bn' => null]);

    $this->actingAs($this->user)->post('/my-places', suggestionPayload(['name_bn' => '']))->assertSessionHasErrors('name_en');

    expect(Place::query()->count())->toBe(1);
});

it('limits how many suggestions can wait for review', function (): void {
    Place::factory()->count(10)->suggestedBy($this->user)->create();

    $this->actingAs($this->user)->post('/my-places', suggestionPayload())->assertSessionHasErrors('name_en');

    // Reviewed suggestions do not count.
    Place::query()->limit(3)->update(['status' => PlaceStatus::Rejected->value]);
    $this->actingAs($this->user)->post('/my-places', suggestionPayload())->assertSessionHasNoErrors();
});

it('rate limits suggestions in a bucket of its own', function (): void {
    foreach (range(1, 5) as $number) {
        $this->actingAs($this->user)->post('/my-places', suggestionPayload([
            'name_en' => "Landmark {$number}",
            'name_bn' => '',
            'latitude' => (string) (23.70 + $number / 10),
        ]))->assertRedirect('/my-places');
    }

    $this->actingAs($this->user)->post('/my-places', suggestionPayload(['name_en' => 'One too many', 'name_bn' => '']))->assertStatus(429);
    expect(Place::query()->count())->toBe(5);

    // Another user, and other throttled routes, are not affected.
    $other = User::factory()->approved()->buyer()->create();
    $this->actingAs($other)->post('/my-places', suggestionPayload(['name_en' => 'Fresh start', 'name_bn' => '']))->assertRedirect('/my-places');
    $this->get('/places/suggest?q=landmark')->assertOk();
});

it('lists only my own suggestions', function (): void {
    $mine = Place::factory()->suggestedBy($this->user)->create(['name_en' => 'My Mosque']);
    Place::factory()->suggestedBy($this->user)->rejected('Not a landmark')->create(['name_en' => 'My Shed']);
    $theirs = Place::factory()->suggestedBy()->create(['name_en' => 'Their Mosque']);
    Place::factory()->create(['name_en' => 'Admin Added']);

    $this->actingAs($this->user)->get('/my-places')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('dashboard/places/index')
        ->has('places.data', 2)
        ->where('pending_count', 1)
        ->where('places.data', fn ($rows): bool => collect($rows)->pluck('id')->contains($mine->id)
            && ! collect($rows)->pluck('id')->contains($theirs->id)
            && collect($rows)->every(fn (array $row): bool => ! array_key_exists('submitted_by', $row) && ! array_key_exists('verified_by', $row))));
});

it('shows the rejection reason to the member who suggested the place', function (): void {
    Place::factory()->suggestedBy($this->user)->rejected('Not a public landmark.')->create();

    $this->actingAs($this->user)->get('/my-places')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('places.data.0.status', 'rejected')
        ->where('places.data.0.rejection_reason', 'Not a public landmark.'));
});

it('lets a member withdraw only their own pending suggestion', function (): void {
    $mine = Place::factory()->suggestedBy($this->user)->create();
    $verified = Place::factory()->suggestedBy($this->user)->verified()->create();
    $theirs = Place::factory()->suggestedBy()->create();

    $this->actingAs($this->user)->delete("/my-places/{$theirs->id}")->assertNotFound();
    $this->actingAs($this->user)->delete("/my-places/{$verified->id}")->assertForbidden();
    expect(Place::query()->count())->toBe(3);

    $this->actingAs($this->user)->delete("/my-places/{$mine->id}")->assertRedirect();

    expect(Place::query()->whereKey($mine->id)->exists())->toBeFalse()
        ->and(ActivityLog::query()->where('action', 'place.withdrawn')->where('user_id', $this->user->id)->exists())->toBeTrue();
});

it('hides the suggestion pages of other members from the admin place routes', function (): void {
    $theirs = Place::factory()->suggestedBy()->create();

    $this->actingAs($this->user)->get("/admin/places/{$theirs->id}/edit")->assertForbidden();
    $this->actingAs($this->user)->put("/admin/places/{$theirs->id}", [])->assertForbidden();
    $this->actingAs($this->user)->patch("/admin/places/{$theirs->id}/verify")->assertForbidden();
});

it('serves the pages in English too', function (): void {
    $this->actingAs($this->user)->get('/en/my-places')->assertOk();
    $this->actingAs($this->user)->get('/en/my-places/create')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('dashboard/places/create')
        ->has('categories', 16));
});
