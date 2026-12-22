<?php

namespace Database\Factories;

use App\Enums\Furnishing;
use App\Enums\PropertyStatus;
use App\Enums\TenantType;
use App\Models\Area;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyImage;
use App\Models\Upazila;
use App\Models\User;
use Database\Factories\Concerns\FakesBangladeshNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    use FakesBangladeshNames;

    /**
     * Define the model's default state.
     *
     * Listings are drafts by default, owned by an approved seller, with a
     * consistent division, district, upazila and area chain.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $place = $this->placeName();
        $rent = fake()->numberBetween(30, 400) * 500;
        $bedrooms = fake()->numberBetween(1, 5);

        return [
            'user_id' => User::factory()->approved()->seller(),
            'category_id' => PropertyCategory::factory(),
            'subcategory_id' => null,
            'title' => "{$place['name_bn']}-এ {$bedrooms} বেডরুমের ফ্ল্যাট ভাড়া",
            'slug' => $this->uniqueSlug("flat for rent in {$place['name_en']}"),
            'description' => fake()->paragraphs(2, true),
            'size_sqft' => fake()->numberBetween(5, 30) * 100,
            'monthly_rent' => $rent,
            'advance_rent' => $rent * 2,
            'security_deposit' => null,
            'service_charge' => fake()->numberBetween(5, 30) * 100,
            'utility_bill' => null,
            'other_charges' => null,
            'rent_type' => 'monthly',
            'available_from' => now()->addDays(fake()->numberBetween(1, 45))->toDateString(),
            'status' => PropertyStatus::Draft,
            'district_id' => District::factory(),
            'division_id' => fn (array $attributes) => District::query()->whereKey($attributes['district_id'])->firstOrFail()->division_id,
            'city_id' => null,
            'upazila_id' => fn (array $attributes) => Upazila::factory()->create(['district_id' => $attributes['district_id']])->id,
            'area_id' => fn (array $attributes) => Area::factory()->create(['upazila_id' => $attributes['upazila_id']])->id,
            'road_address' => 'Road '.fake()->numberBetween(1, 30).', House '.fake()->numberBetween(1, 120),
            'full_address' => "House {$bedrooms}, {$place['name_en']}, Bangladesh",
            'latitude' => fake()->randomFloat(7, 22.0, 25.0),
            'longitude' => fake()->randomFloat(7, 89.0, 92.0),
            'contact_phone' => '01'.fake()->numberBetween(3, 9).fake()->numerify('########'),
            'whatsapp_number' => null,
            'show_phone' => true,
            'bedrooms' => $bedrooms,
            'bathrooms' => fake()->numberBetween(1, $bedrooms),
            'balcony' => fake()->numberBetween(0, 3),
            'floor_number' => fake()->numberBetween(1, 8),
            'total_floors' => fake()->numberBetween(8, 12),
            'furnishing' => fake()->randomElement(Furnishing::cases()),
            'tenant_type' => fake()->randomElement(TenantType::cases()),
            'has_parking' => fake()->boolean(),
            'has_lift' => fake()->boolean(),
            'views_count' => 0,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PropertyStatus::Draft,
            'published_at' => null,
            'approved_at' => null,
            'approved_by' => null,
            'expires_at' => null,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PropertyStatus::Pending,
            'published_at' => null,
            'approved_at' => null,
            'approved_by' => null,
            'expires_at' => null,
        ]);
    }

    /**
     * Approved and live for the next 30 days.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PropertyStatus::Approved,
            'published_at' => now(),
            'approved_at' => now(),
            'approved_by' => User::factory()->approved()->admin(),
            'expires_at' => now()->addDays(30),
        ]);
    }

    public function rented(): static
    {
        return $this->approved()->state(fn (array $attributes) => [
            'status' => PropertyStatus::Rented,
            'rented_at' => now(),
        ]);
    }

    /**
     * Marked expired by the system; the listing's expiry date is in the past.
     */
    public function expired(): static
    {
        return $this->approved()->state(fn (array $attributes) => [
            'status' => PropertyStatus::Expired,
            'published_at' => now()->subDays(40),
            'expires_at' => now()->subDays(10),
        ]);
    }

    /**
     * Still marked approved although the expiry date has passed (the expiry job has not run yet).
     */
    public function lapsed(): static
    {
        return $this->approved()->state(fn (array $attributes) => [
            'published_at' => now()->subDays(40),
            'expires_at' => now()->subDay(),
        ]);
    }

    public function rejected(string $reason = 'Photos do not match the description.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PropertyStatus::Rejected,
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * Place the listing within roughly 9 km of central Dhaka.
     */
    public function nearDhaka(): static
    {
        return $this->state(fn (array $attributes) => [
            'latitude' => round(23.81 + fake()->randomFloat(4, -0.08, 0.08), 7),
            'longitude' => round(90.41 + fake()->randomFloat(4, -0.08, 0.08), 7),
        ]);
    }

    /**
     * Attach the given number of images, the first being the cover.
     */
    public function withImages(int $count = 3): static
    {
        return $this->afterCreating(function (Property $property) use ($count): void {
            for ($position = 0; $position < $count; $position++) {
                PropertyImage::factory()->for($property)->state([
                    'is_cover' => $position === 0,
                    'sort_order' => $position,
                ])->create();
            }
        });
    }
}
