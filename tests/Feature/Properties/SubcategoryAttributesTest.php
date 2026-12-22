<?php

use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Services\PropertyWorkflow;
use App\Services\ReferenceData;
use Database\Seeders\AttributeSeeder;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Properties\PropertyFixtures;

beforeEach(function (): void {
    Notification::fake();
    $this->owner = PropertyFixtures::seller();
    $this->payload = PropertyFixtures::payload();
    $this->category = PropertyCategory::findOrFail($this->payload['category_id']);
    $this->mess = PropertySubcategory::factory()->create(['category_id' => $this->category->id, 'slug' => 'mess']);
    $this->flat = PropertySubcategory::factory()->create(['category_id' => $this->category->id, 'slug' => 'flat-apartment']);
    $this->seats = PropertyAttributeDefinition::factory()->create(['category_id' => $this->category->id, 'type' => 'number', 'sort_order' => 1]);
    $this->seats->subcategories()->attach($this->mess);
    $this->everywhere = PropertyAttributeDefinition::factory()->create(['category_id' => $this->category->id, 'type' => 'number', 'sort_order' => 2]);
});

it('offers a scoped attribute only for its own subcategories', function (): void {
    $reference = app(ReferenceData::class);

    $forMess = array_column($reference->attributesFor($this->category->id, $this->mess->id), 'id');
    $forFlat = array_column($reference->attributesFor($this->category->id, $this->flat->id), 'id');
    $forNone = array_column($reference->attributesFor($this->category->id, null), 'id');

    expect($forMess)->toBe([$this->seats->id, $this->everywhere->id])
        ->and($forFlat)->toBe([$this->everywhere->id])
        ->and($forNone)->toBe([$this->everywhere->id]);

    $exposed = collect($reference->categories())->firstWhere('id', $this->category->id)['attributes'];

    expect(collect($exposed)->firstWhere('id', $this->seats->id)['subcategory_ids'])->toBe([$this->mess->id])
        ->and(collect($exposed)->firstWhere('id', $this->everywhere->id)['subcategory_ids'])->toBe([]);
});

it('stores scoped attributes for the right subcategory', function (): void {
    $this->actingAs($this->owner)->post('/my-properties', [
        ...$this->payload,
        'subcategory_id' => $this->mess->id,
        'attributes' => [$this->seats->id => '6', $this->everywhere->id => '2'],
    ])->assertSessionHasNoErrors();

    expect(Property::query()->firstOrFail()->attributeValues()->pluck('value', 'definition_id')->all())
        ->toBe([$this->seats->id => '6', $this->everywhere->id => '2']);
});

it('rejects a value for an attribute scoped to another subcategory', function (): void {
    $this->actingAs($this->owner)->post('/my-properties', [
        ...$this->payload,
        'subcategory_id' => $this->flat->id,
        'attributes' => [$this->seats->id => '6'],
    ])->assertSessionHasErrors(["attributes.{$this->seats->id}"]);

    $this->actingAs($this->owner)->post('/my-properties', [
        ...$this->payload,
        'attributes' => [$this->seats->id => '6'],
    ])->assertSessionHasErrors(["attributes.{$this->seats->id}"]);

    expect(Property::count())->toBe(0);
});

it('ignores empty values of inapplicable attributes', function (): void {
    $this->actingAs($this->owner)->post('/my-properties', [
        ...$this->payload,
        'subcategory_id' => $this->flat->id,
        'attributes' => [$this->seats->id => '', $this->everywhere->id => '1'],
    ])->assertSessionHasNoErrors();

    expect(Property::query()->firstOrFail()->attributeValues()->pluck('definition_id')->all())->toBe([$this->everywhere->id]);
});

it('only requires scoped attributes for the matching subcategory', function (): void {
    $this->seats->update(['is_required' => true]);
    app(ReferenceData::class)->forget();

    $mess = PropertyFixtures::listing($this->owner, 'draft', images: 1, attributes: ['category_id' => $this->category->id, 'subcategory_id' => $this->mess->id]);
    $flat = PropertyFixtures::listing($this->owner, 'draft', images: 1, attributes: ['category_id' => $this->category->id, 'subcategory_id' => $this->flat->id]);

    $workflow = app(PropertyWorkflow::class);

    expect($workflow->submissionBlockers($mess))->toHaveKey('blockers.attributes')
        ->and($workflow->submissionBlockers($flat))->not->toHaveKey('blockers.attributes');
});

it('drops stored values that no longer apply when the subcategory changes', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'draft', attributes: ['category_id' => $this->category->id, 'subcategory_id' => $this->mess->id]);
    PropertyAttribute::factory()->create(['property_id' => $property->id, 'definition_id' => $this->seats->id, 'value' => '8']);
    PropertyAttribute::factory()->create(['property_id' => $property->id, 'definition_id' => $this->everywhere->id, 'value' => '2']);

    $this->actingAs($this->owner)->put("/my-properties/{$property->id}", [
        ...$this->payload,
        'subcategory_id' => $this->flat->id,
        'attributes' => [$this->everywhere->id => '2'],
    ])->assertSessionHasNoErrors();

    expect($property->attributeValues()->pluck('definition_id')->all())->toBe([$this->everywhere->id]);
});

it('hides stale values of a scoped attribute on the public details page', function (): void {
    $property = Property::factory()->approved()->withImages(1)->create(['category_id' => $this->category->id, 'subcategory_id' => $this->flat->id]);
    $this->seats->update(['label_en' => 'Seats']);
    $this->everywhere->update(['label_en' => 'Rooms']);
    PropertyAttribute::factory()->create(['property_id' => $property->id, 'definition_id' => $this->seats->id, 'value' => '8']);
    PropertyAttribute::factory()->create(['property_id' => $property->id, 'definition_id' => $this->everywhere->id, 'value' => '2']);

    $this->withoutVite();
    $response = $this->get("/en/properties/{$property->id}-{$property->slug}")->assertOk();

    expect($response->inertiaProps('property.attributes'))->toBe([['label' => 'Rooms', 'value' => '2']]);
});

it('seeds seat and meal fields for mess and hostel only and stays idempotent', function (): void {
    $this->seed(AttributeSeeder::class);
    $this->seed(AttributeSeeder::class);

    $residential = PropertyCategory::where('slug', 'residential')->firstOrFail();
    $scopeSlugs = fn (string $key): array => PropertyAttributeDefinition::where('category_id', $residential->id)->where('key', $key)->firstOrFail()
        ->subcategories()->orderBy('slug')->pluck('slug')->all();

    expect($scopeSlugs('seat_count'))->toBe(['hostel', 'mess'])
        ->and($scopeSlugs('meals_included'))->toBe(['hostel', 'mess'])
        ->and($scopeSlugs('facing'))->toBe([])
        ->and(PropertyAttributeDefinition::where('category_id', $residential->id)->where('key', 'seat_count')->count())->toBe(1);
});

it('lets an admin scope an attribute to subcategories of its own category only', function (): void {
    $admin = PropertyFixtures::admin();
    $other = PropertySubcategory::factory()->create();
    $base = "/admin/property-categories/{$this->category->id}/attributes";

    $this->actingAs($admin)->post($base, [
        'key' => 'bunk_beds', 'label_bn' => 'বাঙ্ক', 'label_en' => 'Bunk beds', 'type' => 'number',
        'subcategory_ids' => [$other->id],
    ])->assertSessionHasErrors('subcategory_ids.0');

    $this->post($base, [
        'key' => 'bunk_beds', 'label_bn' => 'বাঙ্ক', 'label_en' => 'Bunk beds', 'type' => 'number',
        'subcategory_ids' => [$this->mess->id],
    ])->assertSessionHasNoErrors();

    $created = PropertyAttributeDefinition::where('key', 'bunk_beds')->firstOrFail();
    expect($created->subcategories()->pluck('property_subcategories.id')->all())->toBe([$this->mess->id]);

    $this->put("{$base}/{$created->id}", [
        'label_bn' => 'বাঙ্ক', 'label_en' => 'Bunk beds', 'type' => 'number', 'subcategory_ids' => [],
    ])->assertSessionHasNoErrors();

    expect($created->subcategories()->count())->toBe(0);
});

it('exposes the scope on the admin category page', function (): void {
    $this->actingAs(PropertyFixtures::admin())->get("/admin/property-categories/{$this->category->id}")
        ->assertInertia(fn ($page) => $page
            ->where('attributes.0.id', $this->seats->id)
            ->where('attributes.0.subcategory_ids', [$this->mess->id])
            ->where('attributes.1.subcategory_ids', []));
});

it('refuses to delete a subcategory that attributes are scoped to', function (): void {
    $this->actingAs(PropertyFixtures::admin())
        ->delete("/admin/property-categories/{$this->category->id}/subcategories/{$this->mess->id}")
        ->assertSessionHas('error');

    expect(PropertySubcategory::find($this->mess->id))->not->toBeNull();
});
