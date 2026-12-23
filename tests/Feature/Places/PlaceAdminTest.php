<?php

use App\Enums\PlaceSource;
use App\Enums\PlaceStatus;
use App\Models\ActivityLog;
use App\Models\District;
use App\Models\Place;
use App\Models\Upazila;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function placePayload(array $overrides = []): array
{
    return array_replace([
        'name_bn' => 'ঢাকা মেডিকেল কলেজ',
        'name_en' => 'Dhaka Medical College',
        'category' => 'hospital',
        'address' => 'Secretariat Road, Dhaka',
        'latitude' => '23.7256',
        'longitude' => '90.3978',
        'source' => 'manual',
        'source_note' => 'Typed from the public signboard.',
        'is_public' => true,
    ], $overrides);
}

it('keeps every admin place route away from guests and non-admins', function (): void {
    $place = Place::factory()->pending()->create();
    $routes = [
        ['get', '/admin/places'],
        ['get', '/admin/places/create'],
        ['get', '/admin/places/duplicates'],
        ['get', '/admin/places/import'],
        ['post', '/admin/places'],
        ['post', '/admin/places/import/preview'],
        ['post', '/admin/places/import'],
        ['get', "/admin/places/{$place->id}/edit"],
        ['put', "/admin/places/{$place->id}"],
        ['patch', "/admin/places/{$place->id}/verify"],
        ['patch', "/admin/places/{$place->id}/reject"],
        ['patch', "/admin/places/{$place->id}/archive"],
        ['patch', "/admin/places/{$place->id}/restore"],
        ['patch', "/admin/places/{$place->id}/visibility"],
    ];

    foreach ($routes as [$method, $url]) {
        $this->{$method}($url)->assertRedirect('/admin/login');
    }

    foreach (['seller', 'buyer'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create());

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }
    }

    expect($place->fresh()->status)->toBe(PlaceStatus::Pending);
});

it('lists places with filters, search and counts', function (): void {
    Place::factory()->count(2)->pending()->create();
    Place::factory()->create(['name_en' => 'Square Hospital', 'category' => 'hospital', 'source' => PlaceSource::Osm]);
    Place::factory()->archived()->create();

    $this->actingAs($this->admin)->get('/admin/places')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('admin/places/index')
        ->where('counts', ['all' => 4, 'pending' => 2, 'verified' => 1, 'rejected' => 0, 'archived' => 1])
        ->has('places.data', 4));

    $this->actingAs($this->admin)->get('/admin/places?status=pending')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('places.data', 2)
        ->where('filters.status', 'pending'));

    $this->actingAs($this->admin)->get('/admin/places?q=square&source=osm&category=hospital')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('places.data', 1)
        ->where('places.data.0.name_en', 'Square Hospital'));

    $this->actingAs($this->admin)->get('/admin/places?status=bogus')->assertSessionHasErrors('status');
});

it('flags likely duplicates in the pending queue', function (): void {
    Place::factory()->at(23.7256, 90.3978)->create(['name_en' => 'Dhaka Medical College', 'name_bn' => null]);
    Place::factory()->at(23.7258, 90.3979)->suggestedBy()->create(['name_en' => 'Dhaka Medical College', 'name_bn' => null]);

    $this->actingAs($this->admin)->get('/admin/places?status=pending')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('places.data.0.duplicate_count', 1));
});

it('adds a verified place and writes the audit log', function (): void {
    $this->actingAs($this->admin)->post('/admin/places', placePayload())->assertRedirect();

    $place = Place::query()->firstOrFail();

    expect($place->status)->toBe(PlaceStatus::Verified)
        ->and($place->source)->toBe(PlaceSource::Manual)
        ->and($place->slug)->toBe('dhaka-medical-college')
        ->and($place->verified_by)->toBe($this->admin->id)
        ->and($place->verified_at)->not->toBeNull()
        ->and($place->is_public)->toBeTrue()
        ->and(ActivityLog::query()->where('action', 'place.created')->where('subject_type', 'place')->where('subject_id', $place->id)->exists())->toBeTrue();
});

it('needs at least one name and a category', function (): void {
    $this->actingAs($this->admin)->post('/admin/places', placePayload(['name_bn' => '', 'name_en' => '']))
        ->assertSessionHasErrors(['name_bn', 'name_en']);
    $this->actingAs($this->admin)->post('/admin/places', placePayload(['category' => 'spaceport']))
        ->assertSessionHasErrors('category');

    expect(Place::query()->count())->toBe(0);
});

it('accepts a Bangla-only name', function (): void {
    $this->actingAs($this->admin)->post('/admin/places', placePayload(['name_en' => '']))->assertSessionHasNoErrors();

    expect(Place::query()->firstOrFail()->name_en)->toBeNull();
});

it('refuses coordinates outside Bangladesh and accepts the edges', function (array $coordinates, bool $valid): void {
    $response = $this->actingAs($this->admin)->post('/admin/places', placePayload($coordinates));

    $valid ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors(array_keys($coordinates));
    expect(Place::query()->count())->toBe($valid ? 1 : 0);
})->with([
    'lat too low' => [['latitude' => '20.4'], false],
    'lat too high' => [['latitude' => '26.8'], false],
    'lng too low' => [['longitude' => '87.9'], false],
    'lng too high' => [['longitude' => '92.8'], false],
    'London' => [['latitude' => '51.5', 'longitude' => '-0.12'], false],
    'text' => [['latitude' => 'north'], false],
    'south edge' => [['latitude' => '20.5'], true],
    'north-east edge' => [['latitude' => '26.7', 'longitude' => '92.7'], true],
    'Bangla digits' => [['latitude' => '২৩.৭২৫৬', 'longitude' => '৯০.৩৯৭৮'], true],
]);

it('requires coordinates', function (): void {
    $this->actingAs($this->admin)->post('/admin/places', placePayload(['latitude' => null, 'longitude' => null]))
        ->assertSessionHasErrors(['latitude', 'longitude']);
});

it('checks the area chain belongs together', function (): void {
    $district = District::factory()->create();
    $otherUpazila = Upazila::factory()->create();

    $this->actingAs($this->admin)->post('/admin/places', placePayload(['district_id' => $district->id, 'upazila_id' => $otherUpazila->id]))
        ->assertSessionHasErrors('upazila_id');

    $upazila = Upazila::factory()->create(['district_id' => $district->id]);

    $this->actingAs($this->admin)->post('/admin/places', placePayload(['district_id' => $district->id, 'upazila_id' => $upazila->id]))
        ->assertSessionHasNoErrors();

    expect(Place::query()->firstOrFail()->upazila_id)->toBe($upazila->id);
});

it('asks for confirmation before adding a likely duplicate', function (): void {
    Place::factory()->at(23.7256, 90.3978)->create(['name_en' => 'Dhaka Medical College', 'name_bn' => null]);

    $this->actingAs($this->admin)->post('/admin/places', placePayload(['name_bn' => '']))
        ->assertSessionHasErrors('confirm_duplicate');
    expect(Place::query()->count())->toBe(1);

    $this->actingAs($this->admin)->post('/admin/places', placePayload(['name_bn' => '', 'confirm_duplicate' => true]))
        ->assertSessionHasNoErrors();

    $log = ActivityLog::query()->where('action', 'place.created')->firstOrFail();
    expect(Place::query()->count())->toBe(2)
        ->and($log->properties['duplicate_confirmed'])->toBeTrue();
});

it('edits a place without changing its source or status', function (): void {
    $place = Place::factory()->suggestedBy()->create();

    $this->actingAs($this->admin)->put("/admin/places/{$place->id}", placePayload(['category' => 'clinic', 'source' => 'osm']))
        ->assertSessionHasNoErrors();

    $place->refresh();

    expect($place->category->value)->toBe('clinic')
        ->and($place->source)->toBe(PlaceSource::UserSubmitted)
        ->and($place->status)->toBe(PlaceStatus::Pending)
        ->and(ActivityLog::query()->where('action', 'place.updated')->where('subject_id', $place->id)->exists())->toBeTrue();
});

it('shows the edit form with the duplicates of the place', function (): void {
    $twin = Place::factory()->at(23.7256, 90.3978)->create(['name_en' => 'Dhaka Medical College', 'name_bn' => null]);
    $place = Place::factory()->at(23.7257, 90.3978)->suggestedBy()->create(['name_en' => 'Dhaka Medical College', 'name_bn' => null]);

    $this->actingAs($this->admin)->get("/admin/places/{$place->id}/edit")->assertInertia(fn (AssertableInertia $page) => $page
        ->component('admin/places/form')
        ->where('place.id', $place->id)
        ->has('duplicates', 1)
        ->where('duplicates.0.id', $twin->id)
        ->has('categories', 16)
        ->where('bounds.lat', [20.5, 26.7]));
});

it('searches duplicates as JSON for the form', function (): void {
    Place::factory()->at(23.7256, 90.3978)->create(['name_en' => 'Dhaka Medical College', 'name_bn' => null]);

    $this->actingAs($this->admin)->getJson('/admin/places/duplicates?name_en=Dhaka+Medical+College&latitude=23.7257&longitude=90.3978')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.reason', 'nearby');

    $this->actingAs($this->admin)->getJson('/admin/places/duplicates?name_en=x&latitude=10&longitude=90')->assertUnprocessable();
});

it('verifies a pending place', function (): void {
    $place = Place::factory()->suggestedBy()->create();

    $this->actingAs($this->admin)->patch("/admin/places/{$place->id}/verify")->assertSessionHasNoErrors();

    $place->refresh();

    expect($place->status)->toBe(PlaceStatus::Verified)
        ->and($place->verified_by)->toBe($this->admin->id)
        ->and($place->verified_at)->not->toBeNull()
        ->and(Place::query()->publiclyVisible()->whereKey($place->id)->exists())->toBeTrue()
        ->and(ActivityLog::query()->where('action', 'place.verified')->where('subject_id', $place->id)->exists())->toBeTrue();
});

it('needs explicit confirmation to verify a flagged duplicate', function (): void {
    Place::factory()->at(23.7256, 90.3978)->create(['name_en' => 'Dhaka Medical College', 'name_bn' => null]);
    $place = Place::factory()->at(23.7257, 90.3978)->suggestedBy()->create(['name_en' => 'Dhaka Medical College', 'name_bn' => null]);

    $this->actingAs($this->admin)->patch("/admin/places/{$place->id}/verify")->assertSessionHasErrors('confirm_duplicate');
    expect($place->fresh()->status)->toBe(PlaceStatus::Pending);

    $this->actingAs($this->admin)->patch("/admin/places/{$place->id}/verify", ['confirm_duplicate' => true])->assertSessionHasNoErrors();

    $log = ActivityLog::query()->where('action', 'place.verified')->firstOrFail();
    expect($place->fresh()->status)->toBe(PlaceStatus::Verified)
        ->and($log->properties['duplicate_confirmed'])->toBeTrue();
});

it('rejects a pending place with a reason', function (): void {
    $place = Place::factory()->suggestedBy()->create();

    $this->actingAs($this->admin)->patch("/admin/places/{$place->id}/reject")->assertSessionHasErrors('reason');
    $this->actingAs($this->admin)->patch("/admin/places/{$place->id}/reject", ['reason' => 'Not a public landmark.'])->assertSessionHasNoErrors();

    $place->refresh();

    expect($place->status)->toBe(PlaceStatus::Rejected)
        ->and($place->rejection_reason)->toBe('Not a public landmark.')
        ->and(Place::query()->publiclyVisible()->count())->toBe(0)
        ->and(ActivityLog::query()->where('action', 'place.rejected')->firstOrFail()->properties['reason'])->toBe('Not a public landmark.');
});

it('archives and restores a place', function (): void {
    $verified = Place::factory()->create();
    $pending = Place::factory()->pending()->create();

    $this->actingAs($this->admin)->patch("/admin/places/{$verified->id}/archive");
    $this->actingAs($this->admin)->patch("/admin/places/{$pending->id}/archive");

    expect($verified->fresh()->status)->toBe(PlaceStatus::Archived)
        ->and(Place::query()->publiclyVisible()->count())->toBe(0);

    $this->actingAs($this->admin)->patch("/admin/places/{$verified->id}/restore");
    $this->actingAs($this->admin)->patch("/admin/places/{$pending->id}/restore");

    expect($verified->fresh()->status)->toBe(PlaceStatus::Verified)
        ->and($pending->fresh()->status)->toBe(PlaceStatus::Pending)
        ->and(ActivityLog::query()->whereIn('action', ['place.archived', 'place.restored'])->count())->toBe(4);
});

it('refuses a status change the current status does not allow', function (string $action, PlaceStatus $from): void {
    $place = Place::factory()->create(['status' => $from]);
    $payload = $action === 'reject' ? ['reason' => 'No reason'] : [];

    $this->actingAs($this->admin)->patch("/admin/places/{$place->id}/{$action}", $payload)->assertSessionHasErrors('status');

    expect($place->fresh()->status)->toBe($from)
        ->and(ActivityLog::query()->where('action', 'like', 'place.%')->count())->toBe(0);
})->with([
    'verify a verified place' => ['verify', PlaceStatus::Verified],
    'verify an archived place' => ['verify', PlaceStatus::Archived],
    'reject a verified place' => ['reject', PlaceStatus::Verified],
    'archive an archived place' => ['archive', PlaceStatus::Archived],
    'restore a verified place' => ['restore', PlaceStatus::Verified],
]);

it('can verify a rejected place again', function (): void {
    $place = Place::factory()->rejected()->create();

    $this->actingAs($this->admin)->patch("/admin/places/{$place->id}/verify")->assertSessionHasNoErrors();

    expect($place->fresh()->status)->toBe(PlaceStatus::Verified)
        ->and($place->fresh()->rejection_reason)->toBeNull();
});

it('switches public visibility', function (): void {
    $place = Place::factory()->create();

    $this->actingAs($this->admin)->patch("/admin/places/{$place->id}/visibility", ['is_public' => false])->assertSessionHasNoErrors();
    expect(Place::query()->publiclyVisible()->count())->toBe(0);

    $this->actingAs($this->admin)->patch("/admin/places/{$place->id}/visibility", ['is_public' => true]);
    expect(Place::query()->publiclyVisible()->count())->toBe(1)
        ->and(ActivityLog::query()->where('action', 'place.visibility_changed')->count())->toBe(2);

    $this->actingAs($this->admin)->patch("/admin/places/{$place->id}/visibility", [])->assertSessionHasErrors('is_public');
});
