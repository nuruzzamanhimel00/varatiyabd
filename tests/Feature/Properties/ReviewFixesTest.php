<?php

use App\Enums\PropertyStatus;
use App\Models\Area;
use App\Models\City;
use App\Models\District;
use App\Models\Division;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Models\PropertyImage;
use App\Models\Upazila;
use App\Notifications\PropertyExpiredNotification;
use App\Services\PropertyImageService;
use App\Services\PropertyWorkflow;
use App\Services\ReferenceData;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Properties\PropertyFixtures;

beforeEach(function (): void {
    Notification::fake();
    $this->owner = PropertyFixtures::seller();
    $this->admin = PropertyFixtures::admin();
    $this->workflow = app(PropertyWorkflow::class);
});

it('blocks approval of a listing without a cover, a map point or required attributes', function (): void {
    $noCover = PropertyFixtures::listing($this->owner, 'pending', images: 1);
    $noCover->images()->update(['is_cover' => false]);
    $this->actingAs($this->admin)->post("/admin/properties/{$noCover->id}/approve")->assertSessionHasErrors('blockers.cover');

    $noPoint = PropertyFixtures::listing($this->owner, 'pending', images: 1, attributes: ['latitude' => null, 'longitude' => null]);
    $this->actingAs($this->admin)->post("/admin/properties/{$noPoint->id}/approve")->assertSessionHasErrors('blockers.location');

    $category = PropertyCategory::factory()->create();
    PropertyAttributeDefinition::factory()->create(['category_id' => $category->id, 'is_required' => true, 'type' => 'number']);
    app(ReferenceData::class)->forget();
    $noAttribute = PropertyFixtures::listing($this->owner, 'pending', images: 1, attributes: ['category_id' => $category->id]);
    $this->actingAs($this->admin)->post("/admin/properties/{$noAttribute->id}/approve")->assertSessionHasErrors('blockers.attributes');

    expect(Property::query()->where('status', 'approved')->count())->toBe(0);
});

it('refuses edits that would make a live listing incomplete', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'approved', images: 1);

    expect(fn () => $this->workflow->applyEdit($property, ['latitude' => null, 'longitude' => null], [], $this->owner))
        ->toThrow(ValidationException::class);
    expect($property->fresh()->latitude)->not->toBeNull()
        ->and($property->fresh()->status)->toBe(PropertyStatus::Approved);
});

it('refuses clearing a required attribute or switching to a category whose required attributes are missing', function (): void {
    $category = PropertyCategory::factory()->create();
    $definition = PropertyAttributeDefinition::factory()->create(['category_id' => $category->id, 'is_required' => true, 'type' => 'number']);
    $property = PropertyFixtures::listing($this->owner, 'approved', images: 1, attributes: ['category_id' => $category->id]);
    app(ReferenceData::class)->forget();
    PropertyAttribute::query()->create(['property_id' => $property->id, 'definition_id' => $definition->id, 'value' => '3']);

    expect(fn () => $this->workflow->applyEdit($property, [], [$definition->id => null], $this->owner))->toThrow(ValidationException::class);
    expect($property->attributeValues()->count())->toBe(1);

    $other = PropertyCategory::factory()->create();
    PropertyAttributeDefinition::factory()->create(['category_id' => $other->id, 'is_required' => true, 'type' => 'number']);

    app(ReferenceData::class)->forget();
    expect(fn () => $this->workflow->applyEdit($property->fresh(), ['category_id' => $other->id], [], $this->owner))->toThrow(ValidationException::class);
    expect($property->fresh()->category_id)->toBe($category->id)
        ->and($property->attributeValues()->count())->toBe(1);
});

it('still lets drafts be saved incomplete', function (): void {
    $draft = PropertyFixtures::listing($this->owner, 'draft');

    expect($this->workflow->applyEdit($draft, ['latitude' => null, 'longitude' => null], [], $this->owner))->toBeFalse();
});

it('normalises bangla digits in number attributes', function (): void {
    $payload = PropertyFixtures::payload();
    $definition = PropertyAttributeDefinition::factory()->create(['category_id' => $payload['category_id'], 'type' => 'number']);

    $this->actingAs($this->owner)->post('/my-properties', [...$payload, 'attributes' => [$definition->id => '১২']])
        ->assertSessionHasNoErrors();

    expect(PropertyAttribute::query()->where('definition_id', $definition->id)->value('value'))->toBe('12');
});

it('keeps values of inactive definitions and drops values of other categories', function (): void {
    $category = PropertyCategory::factory()->create();
    $active = PropertyAttributeDefinition::factory()->create(['category_id' => $category->id, 'type' => 'text']);
    $inactive = PropertyAttributeDefinition::factory()->create(['category_id' => $category->id, 'type' => 'text', 'is_active' => false]);
    $foreign = PropertyAttributeDefinition::factory()->create(['type' => 'text']);
    $property = PropertyFixtures::listing($this->owner, 'draft', attributes: ['category_id' => $category->id]);

    foreach ([$active, $inactive, $foreign] as $definition) {
        PropertyAttribute::query()->create(['property_id' => $property->id, 'definition_id' => $definition->id, 'value' => 'x']);
    }

    $this->workflow->applyEdit($property, [], [$active->id => 'kept'], $this->owner);

    expect($property->attributeValues()->pluck('value', 'definition_id')->all())
        ->toBe([$active->id => 'kept', $inactive->id => 'x']);
});

it('answers 422 for array input on select attributes', function (): void {
    $payload = PropertyFixtures::payload();
    $definition = PropertyAttributeDefinition::factory()->create([
        'category_id' => $payload['category_id'], 'type' => 'select',
        'options' => [['value' => 'north', 'label_bn' => 'উত্তর', 'label_en' => 'North']],
    ]);

    $this->actingAs($this->owner)->post('/my-properties', [...$payload, 'attributes' => [$definition->id => ['north']]])
        ->assertSessionHasErrors("attributes.{$definition->id}");
});

it('rejects inactive or mismatched locations', function (): void {
    $payload = PropertyFixtures::payload();
    District::query()->whereKey($payload['district_id'])->update(['is_active' => false]);
    $this->actingAs($this->owner)->post('/my-properties', $payload)->assertSessionHasErrors('district_id');
    District::query()->whereKey($payload['district_id'])->update(['is_active' => true]);

    Upazila::query()->whereKey($payload['upazila_id'])->update(['is_active' => false]);
    $this->actingAs($this->owner)->post('/my-properties', $payload)->assertSessionHasErrors('upazila_id');
    Upazila::query()->whereKey($payload['upazila_id'])->update(['is_active' => true]);

    Area::query()->whereKey($payload['area_id'])->update(['is_active' => false]);
    $this->actingAs($this->owner)->post('/my-properties', $payload)->assertSessionHasErrors('area_id');
    Area::query()->whereKey($payload['area_id'])->update(['is_active' => true]);

    Division::query()->whereKey($payload['division_id'])->update(['is_active' => false]);
    $this->actingAs($this->owner)->post('/my-properties', $payload)->assertSessionHasErrors('division_id');
    Division::query()->whereKey($payload['division_id'])->update(['is_active' => true]);

    $this->actingAs($this->owner)->post('/my-properties', [...$payload, 'city_id' => City::factory()->create()->id])->assertSessionHasErrors('city_id');
    $this->actingAs($this->owner)->post('/my-properties', $payload)->assertSessionHasNoErrors();
});

it('keeps expiring after one listing fails', function (): void {
    $bad = PropertyFixtures::listing($this->owner, 'lapsed', images: 1);
    $good = PropertyFixtures::listing($this->owner, 'lapsed', images: 1);
    Property::saving(function (Property $property) use ($bad): void {
        if ($property->id === $bad->id && $property->status === PropertyStatus::Expired) {
            throw new RuntimeException('boom');
        }
    });

    $this->artisan('properties:expire')->assertFailed();
    Property::flushEventListeners();

    expect($bad->fresh()->status)->toBe(PropertyStatus::Approved)
        ->and($good->fresh()->status)->toBe(PropertyStatus::Expired);
    Notification::assertSentToTimes($this->owner, PropertyExpiredNotification::class, 1);
});

it('denies the submit before saving anything', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'approved', images: 1);
    $payload = PropertyFixtures::payload(['title' => 'A brand new title here']);

    $this->actingAs($this->owner)->put("/my-properties/{$property->id}", [...$payload, 'submit' => true])->assertForbidden();

    expect($property->fresh()->title)->not->toBe('A brand new title here')
        ->and($property->fresh()->status)->toBe(PropertyStatus::Approved);
});

it('rejects photos above the pixel limit', function (): void {
    Storage::fake('public');
    $property = PropertyFixtures::listing($this->owner, 'draft');

    expect(PropertyImageService::MAX_PIXELS)->toBe(12_000_000);

    $this->actingAs($this->owner)
        ->post("/my-properties/{$property->id}/images", ['images' => [UploadedFile::fake()->image('huge.jpg', 4000, 3100)]])
        ->assertSessionHasErrors('images');

    expect($property->images()->count())->toBe(0)->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('removes stored files when the database write fails', function (): void {
    Storage::fake('public');
    $property = PropertyFixtures::listing($this->owner, 'draft');
    PropertyImage::creating(fn () => throw new RuntimeException('db down'));

    try {
        app(PropertyImageService::class)->store($property, UploadedFile::fake()->image('a.jpg', 800, 600));
        $thrown = false;
    } catch (RuntimeException) {
        $thrown = true;
    } finally {
        PropertyImage::flushEventListeners();
    }

    expect($thrown)->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and($property->images()->count())->toBe(0);
});
