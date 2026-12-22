<?php

namespace Database\Factories;

use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use Database\Factories\Concerns\FakesBangladeshNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertySubcategory>
 */
class PropertySubcategoryFactory extends Factory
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
            ['name_bn' => 'স্টুডিও', 'name_en' => 'Studio'],
            ['name_bn' => 'ডুপ্লেক্স', 'name_en' => 'Duplex'],
            ['name_bn' => 'পেন্টহাউস', 'name_en' => 'Penthouse'],
            ['name_bn' => 'মেস', 'name_en' => 'Mess'],
            ['name_bn' => 'হোস্টেল', 'name_en' => 'Hostel'],
        ]);

        return [
            'category_id' => PropertyCategory::factory(),
            ...$name,
            'slug' => $this->uniqueSlug($name['name_en']),
            'icon' => null,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Mark the subcategory as inactive.
     */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
