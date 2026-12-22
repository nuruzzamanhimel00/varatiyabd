<?php

namespace Database\Factories;

use App\Models\Division;
use Database\Factories\Concerns\FakesBangladeshNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Division>
 */
class DivisionFactory extends Factory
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
            ...$name,
            'slug' => $this->uniqueSlug($name['name_en']),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Mark the division as inactive.
     */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
