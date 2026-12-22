<?php

namespace Database\Factories;

use App\Models\District;
use App\Models\Division;
use Database\Factories\Concerns\FakesBangladeshNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<District>
 */
class DistrictFactory extends Factory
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
            'division_id' => Division::factory(),
            ...$name,
            'slug' => $this->uniqueSlug($name['name_en']),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Mark the district as inactive.
     */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
