<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\PropertyView;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyView>
 */
class PropertyViewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'user_id' => null,
            'visitor_hash' => hash('sha256', fake()->uuid()),
            'viewed_at' => now(),
        ];
    }
}
