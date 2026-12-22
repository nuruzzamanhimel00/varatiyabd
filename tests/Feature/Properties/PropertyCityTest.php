<?php

use App\Models\Area;
use App\Models\City;
use App\Models\District;
use App\Models\Property;
use App\Models\Upazila;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Properties\PropertyFixtures;

beforeEach(function (): void {
    Notification::fake();
    $this->owner = PropertyFixtures::seller();
});

/**
 * A payload whose location is one consistent chain including a city.
 *
 * @return array<string, mixed>
 */
function payloadWithCity(): array
{
    $district = District::factory()->create();
    $city = City::factory()->create(['district_id' => $district->id]);
    $upazila = Upazila::factory()->create(['district_id' => $district->id, 'city_id' => $city->id]);
    $area = Area::factory()->create(['upazila_id' => $upazila->id, 'city_id' => $city->id]);

    return PropertyFixtures::payload([
        'division_id' => $district->division_id,
        'district_id' => $district->id,
        'city_id' => $city->id,
        'upazila_id' => $upazila->id,
        'area_id' => $area->id,
    ]);
}

it('stores the chosen city with the listing', function (): void {
    $payload = payloadWithCity();

    $this->actingAs($this->owner)->post('/my-properties', $payload)->assertSessionHasNoErrors();

    expect(Property::query()->firstOrFail()->city_id)->toBe($payload['city_id']);
});

it('keeps the city optional', function (): void {
    $this->actingAs($this->owner)->post('/my-properties', PropertyFixtures::payload())->assertSessionHasNoErrors();

    expect(Property::query()->firstOrFail()->city_id)->toBeNull();
});

it('rejects a city from another district', function (): void {
    $payload = payloadWithCity();
    $payload['city_id'] = City::factory()->create()->id;

    $this->actingAs($this->owner)->post('/my-properties', $payload)->assertSessionHasErrors('city_id');
});

it('rejects an upazila or area that belongs to a different city', function (): void {
    $payload = payloadWithCity();
    $otherCity = City::factory()->create(['district_id' => $payload['district_id']]);

    $this->actingAs($this->owner)->post('/my-properties', [...$payload, 'city_id' => $otherCity->id])
        ->assertSessionHasErrors('city_id');

    $upazilaWithoutCity = Upazila::factory()->create(['district_id' => $payload['district_id']]);

    $this->actingAs($this->owner)->post('/my-properties', [...$payload, 'city_id' => $otherCity->id, 'upazila_id' => $upazilaWithoutCity->id, 'area_id' => null])
        ->assertSessionHasNoErrors();
});

it('sends the cities of the saved district to the edit form', function (): void {
    $payload = payloadWithCity();
    $this->actingAs($this->owner)->post('/my-properties', $payload);
    $property = Property::query()->firstOrFail();

    $this->actingAs($this->owner)->get("/my-properties/{$property->id}/edit")->assertInertia(fn (Assert $page) => $page
        ->where('property.city_id', $payload['city_id'])
        ->has('locations.cities', 1)
        ->where('locations.cities.0.id', $payload['city_id']));
});

it('sends a listing back to review when its city changes', function (): void {
    $payload = payloadWithCity();
    $property = PropertyFixtures::listing($this->owner, 'approved', images: 1, attributes: [
        'category_id' => $payload['category_id'], 'division_id' => $payload['division_id'], 'district_id' => $payload['district_id'],
        'city_id' => null, 'upazila_id' => $payload['upazila_id'], 'area_id' => $payload['area_id'],
        'title' => $payload['title'], 'description' => $payload['description'], 'monthly_rent' => $payload['monthly_rent'],
        'size_sqft' => null, 'latitude' => $payload['latitude'], 'longitude' => $payload['longitude'],
        'full_address' => $payload['full_address'], 'road_address' => null,
        'contact_phone' => $payload['contact_phone'], 'whatsapp_number' => null, 'subcategory_id' => null,
    ]);

    $this->actingAs($this->owner)->put("/my-properties/{$property->id}", $payload)->assertSessionHasNoErrors();

    expect($property->fresh()->status->value)->toBe('pending')
        ->and($property->fresh()->city_id)->toBe($payload['city_id']);
});
