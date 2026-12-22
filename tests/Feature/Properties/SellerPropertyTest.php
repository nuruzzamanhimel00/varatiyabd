<?php

use App\Enums\PropertyStatus;
use App\Models\Area;
use App\Models\Property;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Properties\PropertyFixtures;

beforeEach(function (): void {
    Notification::fake();
    $this->owner = PropertyFixtures::seller();
});

it('redirects guests and keeps non sellers out', function (): void {
    $this->get('/my-properties')->assertRedirect('/login');

    $this->actingAs(User::factory()->approved()->buyer()->create())->get('/my-properties')->assertForbidden();
    $this->actingAs(User::factory()->pending()->seller()->create())->get('/my-properties')->assertRedirect('/account/status');
});

it('lists only my listings with status filter, counts and pagination', function (): void {
    PropertyFixtures::listing($this->owner, 'draft');
    PropertyFixtures::listing($this->owner, 'approved', images: 1);
    PropertyFixtures::listing($this->owner, 'approved', images: 1);
    PropertyFixtures::listing(PropertyFixtures::seller(), 'approved', images: 1);

    $this->actingAs($this->owner)->get('/my-properties')
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/properties/index')
            ->has('properties.data', 3)
            ->where('counts.approved', 2)
            ->where('counts.draft', 1)
            ->where('total', 3));

    $this->actingAs($this->owner)->get('/my-properties?status=approved')
        ->assertInertia(fn (Assert $page) => $page
            ->has('properties.data', 2)
            ->where('properties.data.0.can.markRented', true));

    $this->actingAs($this->owner)->get('/my-properties?status=nonsense')->assertSessionHasErrors('status');
});

it('paginates the list', function (): void {
    Property::factory()->count(12)->draft()->create(['user_id' => $this->owner->id]);

    $this->actingAs($this->owner)->get('/my-properties')
        ->assertInertia(fn (Assert $page) => $page->has('properties.data', 10)->where('properties.last_page', 2));
});

it('returns 403 for a foreign listing and 404 for a missing one', function (): void {
    $foreign = PropertyFixtures::listing(PropertyFixtures::seller(), 'draft');

    $this->actingAs($this->owner)->get("/my-properties/{$foreign->id}/edit")->assertForbidden();
    $this->actingAs($this->owner)->put("/my-properties/{$foreign->id}", PropertyFixtures::payload())->assertForbidden();
    $this->actingAs($this->owner)->delete("/my-properties/{$foreign->id}")->assertForbidden();
    $this->actingAs($this->owner)->post("/my-properties/{$foreign->id}/submit")->assertForbidden();
    $this->actingAs($this->owner)->get('/my-properties/999999/edit')->assertNotFound();
});

it('renders the create form with reference data', function (): void {
    PropertyCategory::factory()->create();

    $this->actingAs($this->owner)->get('/my-properties/create')
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/properties/create')
            ->where('property', null)
            ->has('categories', 1)
            ->where('default_phone', $this->owner->phone)
            ->has('limits')
            ->has('bounds'));
});

it('creates a draft and sends the seller to the photo step', function (): void {
    $payload = PropertyFixtures::payload();

    $response = $this->actingAs($this->owner)->post('/my-properties', $payload);

    $property = Property::query()->firstOrFail();
    $response->assertRedirect("/my-properties/{$property->id}/edit?step=photos");
    expect($property->user_id)->toBe($this->owner->id)
        ->and($property->status)->toBe(PropertyStatus::Draft)
        ->and($property->monthly_rent)->toBe(25000);
});

it('cannot mass assign status or owner on create', function (): void {
    $other = PropertyFixtures::seller();

    $this->actingAs($this->owner)->post('/my-properties', PropertyFixtures::payload([
        'status' => 'approved',
        'user_id' => $other->id,
        'approved_by' => $other->id,
    ]))->assertRedirect();

    $property = Property::query()->firstOrFail();
    expect($property->status)->toBe(PropertyStatus::Draft)
        ->and($property->user_id)->toBe($this->owner->id)
        ->and($property->approved_by)->toBeNull();
});

it('validates the listing form', function (array $override, string $field): void {
    $this->actingAs($this->owner)->post('/my-properties', PropertyFixtures::payload($override))
        ->assertSessionHasErrors($field);
    expect(Property::query()->count())->toBe(0);
})->with([
    'missing title' => [['title' => ''], 'title'],
    'rent too low' => [['monthly_rent' => 100], 'monthly_rent'],
    'rent too high' => [['monthly_rent' => 99_999_999], 'monthly_rent'],
    'rent not a number' => [['monthly_rent' => 'cheap'], 'monthly_rent'],
    'latitude outside bangladesh' => [['latitude' => 51.5], 'latitude'],
    'longitude outside bangladesh' => [['longitude' => -0.12], 'longitude'],
    'latitude without longitude' => [['longitude' => null], 'longitude'],
    'bad phone' => [['contact_phone' => '12345'], 'contact_phone'],
    'bad whatsapp' => [['whatsapp_number' => '0123456789'], 'whatsapp_number'],
    'unknown category' => [['category_id' => 9999], 'category_id'],
    'unknown furnishing' => [['furnishing' => 'half'], 'furnishing'],
    'district not in division' => [['division_id' => 9999], 'district_id'],
]);

it('rejects a foreign subcategory, an area without upazila and a stray area', function (): void {
    $other = PropertySubcategory::factory()->create();
    $this->actingAs($this->owner)->post('/my-properties', PropertyFixtures::payload(['subcategory_id' => $other->id]))
        ->assertSessionHasErrors('subcategory_id');

    $this->actingAs($this->owner)->post('/my-properties', PropertyFixtures::payload(['upazila_id' => null]))
        ->assertSessionHasErrors('upazila_id');

    $stray = Area::factory()->create();
    $this->actingAs($this->owner)->post('/my-properties', PropertyFixtures::payload(['area_id' => $stray->id]))
        ->assertSessionHasErrors('area_id');
});

it('normalises bangla digits, commas and phone prefixes', function (): void {
    $this->actingAs($this->owner)->post('/my-properties', PropertyFixtures::payload([
        'monthly_rent' => '২৫,০০০',
        'contact_phone' => '+8801712345678',
        'whatsapp_number' => '০১৮১২৩৪৫৬৭৮',
    ]))->assertSessionHasNoErrors();

    $property = Property::query()->firstOrFail();
    expect($property->monthly_rent)->toBe(25000)
        ->and($property->contact_phone)->toBe('01712345678')
        ->and($property->whatsapp_number)->toBe('01812345678');
});

it('saves category attributes and validates them by type', function (): void {
    $payload = PropertyFixtures::payload();
    $floors = PropertyAttributeDefinition::factory()->create(['category_id' => $payload['category_id'], 'type' => 'number', 'is_required' => true]);
    $gas = PropertyAttributeDefinition::factory()->create(['category_id' => $payload['category_id'], 'type' => 'boolean']);
    $facing = PropertyAttributeDefinition::factory()->create([
        'category_id' => $payload['category_id'], 'type' => 'select',
        'options' => [['value' => 'north', 'label_bn' => 'উত্তর', 'label_en' => 'North']],
    ]);

    $this->actingAs($this->owner)->post('/my-properties', [...$payload, 'attributes' => [
        $floors->id => 'abc', $facing->id => 'up',
    ]])->assertSessionHasErrors(["attributes.{$floors->id}", "attributes.{$facing->id}"]);

    $this->actingAs($this->owner)->post('/my-properties', [...$payload, 'attributes' => [
        $floors->id => '3', $gas->id => true, $facing->id => 'north', 9999 => 'ignored',
    ]])->assertSessionHasNoErrors();

    $property = Property::query()->firstOrFail();
    expect($property->attributeValues()->pluck('value', 'definition_id')->all())
        ->toBe([$floors->id => '3', $gas->id => '1', $facing->id => 'north']);
});

it('updates a draft and keeps it a draft with the same slug', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'draft');
    $payload = PropertyFixtures::payload(['title' => 'Updated flat title']);

    $this->actingAs($this->owner)->put("/my-properties/{$property->id}", $payload)
        ->assertRedirect("/my-properties/{$property->id}/edit");

    expect($property->fresh()->title)->toBe('Updated flat title')
        ->and($property->fresh()->status)->toBe(PropertyStatus::Draft)
        ->and($property->fresh()->slug)->toBe($property->slug);
});

it('sends an approved listing to review on key edits but not on other edits', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'approved', images: 1);
    $payload = PropertyFixtures::payload([
        'title' => $property->title, 'description' => $property->description, 'category_id' => $property->category_id,
        'monthly_rent' => $property->monthly_rent, 'size_sqft' => $property->size_sqft,
        'division_id' => $property->division_id, 'district_id' => $property->district_id,
        'city_id' => null, 'upazila_id' => $property->upazila_id, 'area_id' => $property->area_id,
        'latitude' => $property->latitude, 'longitude' => $property->longitude,
        'full_address' => $property->full_address, 'road_address' => $property->road_address,
        'contact_phone' => $property->contact_phone, 'whatsapp_number' => $property->whatsapp_number,
    ]);

    $this->actingAs($this->owner)->put("/my-properties/{$property->id}", [...$payload, 'bedrooms' => 7, 'advance_rent' => 70000])
        ->assertSessionHasNoErrors();
    expect($property->fresh()->status)->toBe(PropertyStatus::Approved)
        ->and($property->fresh()->bedrooms)->toBe(7);

    $this->actingAs($this->owner)->put("/my-properties/{$property->id}", [...$payload, 'monthly_rent' => 31000])
        ->assertSessionHas('info');
    expect($property->fresh()->status)->toBe(PropertyStatus::Pending);
});

it('refuses edits while pending or expired', function (string $state): void {
    $property = PropertyFixtures::listing($this->owner, $state, images: 1);

    $this->actingAs($this->owner)->put("/my-properties/{$property->id}", PropertyFixtures::payload())->assertForbidden();
})->with(['pending', 'expired']);

it('saves and submits in one step when complete', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'draft', images: 2);

    $this->actingAs($this->owner)
        ->put("/my-properties/{$property->id}", [...PropertyFixtures::payload(), 'submit' => true])
        ->assertRedirect('/my-properties');

    expect($property->fresh()->status)->toBe(PropertyStatus::Pending);
});

it('keeps the saved draft but refuses to submit an incomplete listing', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'draft');

    $this->actingAs($this->owner)
        ->put("/my-properties/{$property->id}", [...PropertyFixtures::payload(['title' => 'Saved title ok']), 'submit' => true])
        ->assertSessionHasErrors('blockers.images');

    expect($property->fresh()->title)->toBe('Saved title ok')
        ->and($property->fresh()->status)->toBe(PropertyStatus::Draft);
});

it('submits via the submit endpoint and validates completeness', function (): void {
    $incomplete = PropertyFixtures::listing($this->owner, 'draft');
    $this->actingAs($this->owner)->post("/my-properties/{$incomplete->id}/submit")->assertSessionHasErrors('blockers.images');

    $ready = PropertyFixtures::listing($this->owner, 'draft', images: 1);
    $this->actingAs($this->owner)->post("/my-properties/{$ready->id}/submit")->assertRedirect('/my-properties');
    expect($ready->fresh()->status)->toBe(PropertyStatus::Pending);

    $this->actingAs($this->owner)->post("/my-properties/{$ready->id}/submit")->assertForbidden();
});

it('lets the owner close, reopen and renew listings', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'approved', images: 1);

    $this->actingAs($this->owner)->post("/my-properties/{$property->id}/mark-rented")->assertSessionHas('success');
    expect($property->fresh()->status)->toBe(PropertyStatus::Rented);

    $this->actingAs($this->owner)->post("/my-properties/{$property->id}/reactivate");
    expect($property->fresh()->status)->toBe(PropertyStatus::Approved);

    $this->actingAs($this->owner)->post("/my-properties/{$property->id}/mark-unavailable");
    expect($property->fresh()->status)->toBe(PropertyStatus::Unavailable);

    $this->actingAs($this->owner)->post("/my-properties/{$property->id}/reactivate");
    $this->actingAs($this->owner)->post("/my-properties/{$property->id}/renew")->assertSessionHas('success');
    expect($property->fresh()->expires_at->isSameDay(now()->addDays(60)))->toBeTrue();

    $expired = PropertyFixtures::listing($this->owner, 'expired', images: 1);
    $this->actingAs($this->owner)->post("/my-properties/{$expired->id}/renew")->assertSessionHas('info');
    expect($expired->fresh()->status)->toBe(PropertyStatus::Pending);
});

it('forbids illegal owner actions', function (): void {
    $draft = PropertyFixtures::listing($this->owner, 'draft');

    $this->actingAs($this->owner)->post("/my-properties/{$draft->id}/mark-rented")->assertForbidden();
    $this->actingAs($this->owner)->post("/my-properties/{$draft->id}/reactivate")->assertForbidden();
    $this->actingAs($this->owner)->post("/my-properties/{$draft->id}/renew")->assertForbidden();
});

it('archives by soft deleting without losing data', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'approved', images: 2);

    $this->actingAs($this->owner)->delete("/my-properties/{$property->id}")->assertRedirect('/my-properties');

    $archived = Property::withTrashed()->findOrFail($property->id);
    expect($archived->trashed())->toBeTrue()
        ->and($archived->status)->toBe(PropertyStatus::Archived)
        ->and($archived->images()->count())->toBe(2);
    $this->actingAs($this->owner)->get("/my-properties/{$property->id}/edit")->assertNotFound();
});

it('blocks suspended sellers', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'draft');
    $this->owner->forceFill(['status' => 'suspended'])->save();

    $this->actingAs($this->owner)->put("/my-properties/{$property->id}", PropertyFixtures::payload())
        ->assertRedirect('/account/status');
});

it('serves the english site under /en', function (): void {
    $this->actingAs($this->owner)->get('/en/my-properties')->assertOk();
});
