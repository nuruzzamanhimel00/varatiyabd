<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\Upazila;
use Database\Factories\Concerns\FakesBangladeshNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Area>
 */
class AreaFactory extends Factory
{
    use FakesBangladeshNames;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->placeName();

        return [
            'upazila_id' => Upazila::factory(),
            'city_id' => null,
            ...$name,
            'slug' => $this->uniqueSlug($name['name_en']),
            'latitude' => fake()->latitude(22.0, 25.0),
            'longitude' => fake()->longitude(89.0, 92.0),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Mark the area as inactive.
     */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
