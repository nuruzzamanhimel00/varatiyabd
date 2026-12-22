<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PropertyImage>
 */
class PropertyImageFactory extends Factory
{
    /**
     * Define the model's default state. No files are written to disk.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::lower(Str::random(16));

        return [
            'property_id' => Property::factory(),
            'path' => "properties/{$name}.jpg",
            'thumb_path' => "properties/thumbs/{$name}.jpg",
            'webp_path' => null,
            'alt_text' => null,
            'is_cover' => false,
            'sort_order' => 0,
            'width' => 1200,
            'height' => 800,
        ];
    }

    /**
     * Mark the image as the listing cover.
     */
    public function cover(): static
    {
        return $this->state(['is_cover' => true]);
    }
}
