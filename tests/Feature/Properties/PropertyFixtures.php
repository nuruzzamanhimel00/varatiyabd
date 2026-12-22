<?php

namespace Tests\Feature\Properties;

use App\Models\Area;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Upazila;
use App\Models\User;

/**
 * Builders shared by the listing tests.
 */
final class PropertyFixtures
{
    public static function seller(): User
    {
        return User::factory()->approved()->seller()->create();
    }

    public static function admin(): User
    {
        return User::factory()->approved()->admin()->create();
    }

    /**
     * A valid form payload; location ids form one consistent chain.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function payload(array $overrides = []): array
    {
        $district = District::factory()->create();
        $upazila = Upazila::factory()->create(['district_id' => $district->id]);
        $area = Area::factory()->create(['upazila_id' => $upazila->id]);
        $category = PropertyCategory::query()->where('slug', 'flat')->first()
            ?? PropertyCategory::factory()->create(['slug' => 'flat']);

        return array_merge([
            'title' => '3 bed flat in Dhanmondi',
            'description' => 'A bright and airy flat close to the lake.',
            'category_id' => $category->id,
            'monthly_rent' => 25000,
            'advance_rent' => 50000,
            'division_id' => $district->division_id,
            'district_id' => $district->id,
            'upazila_id' => $upazila->id,
            'area_id' => $area->id,
            'full_address' => 'House 12, Road 5, Dhanmondi, Dhaka',
            'latitude' => 23.7465,
            'longitude' => 90.376,
            'contact_phone' => '01712345678',
            'bedrooms' => 3,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function listing(User $owner, string $state = 'draft', int $images = 0, array $attributes = []): Property
    {
        $factory = Property::factory()->{$state}()->state(['user_id' => $owner->id, ...$attributes]);

        if ($images > 0) {
            $factory = $factory->withImages($images);
        }

        return $factory->create();
    }
}
