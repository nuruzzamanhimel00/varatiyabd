<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeDefinition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyAttribute>
 */
class PropertyAttributeFactory extends Factory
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
            'definition_id' => PropertyAttributeDefinition::factory(),
            'value' => (string) fake()->numberBetween(1, 10),
        ];
    }
}
