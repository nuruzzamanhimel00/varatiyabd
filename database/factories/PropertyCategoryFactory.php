<?php

namespace Database\Factories;

use App\Models\PropertyCategory;
use Database\Factories\Concerns\FakesBangladeshNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyCategory>
 */
class PropertyCategoryFactory extends Factory
{
    use FakesBangladeshNames;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->randomElement([
            ['name_bn' => 'ফ্ল্যাট', 'name_en' => 'Flat'],
            ['name_bn' => 'বাসা', 'name_en' => 'House'],
            ['name_bn' => 'দোকান', 'name_en' => 'Shop'],
            ['name_bn' => 'অফিস', 'name_en' => 'Office'],
            ['name_bn' => 'গুদাম', 'name_en' => 'Warehouse'],
            ['name_bn' => 'সাবলেট', 'name_en' => 'Sublet'],
        ]);

        return [
            ...$name,
            'slug' => $this->uniqueSlug($name['name_en']),
            'icon' => null,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Mark the category as inactive.
     */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
