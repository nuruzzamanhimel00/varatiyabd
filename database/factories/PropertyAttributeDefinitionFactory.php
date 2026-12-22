<?php

namespace Database\Factories;

use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyAttributeDefinition>
 */
class PropertyAttributeDefinitionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => PropertyCategory::factory(),
            'key' => 'attribute_'.fake()->unique()->numberBetween(1, 99999999),
            'label_bn' => 'বৈশিষ্ট্য',
            'label_en' => fake()->words(2, true),
            'type' => 'integer',
            'options' => null,
            'is_required' => false,
            'is_filterable' => false,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    /**
     * Make the definition apply to every category.
     */
    public function global(): static
    {
        return $this->state(['category_id' => null]);
    }

    /**
     * Make the definition a select list with the given options.
     *
     * @param  list<string>  $options
     */
    public function select(array $options = ['yes', 'no']): static
    {
        return $this->state(['type' => 'select', 'options' => $options]);
    }
}
