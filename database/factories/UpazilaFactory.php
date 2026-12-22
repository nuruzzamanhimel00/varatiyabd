<?php

namespace Database\Factories;

use App\Models\District;
use App\Models\Upazila;
use Database\Factories\Concerns\FakesBangladeshNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Upazila>
 */
class UpazilaFactory extends Factory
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
            'district_id' => District::factory(),
            'city_id' => null,
            ...$name,
            'slug' => $this->uniqueSlug($name['name_en']),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Mark the upazila as inactive.
     */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
