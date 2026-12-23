<?php

namespace Database\Factories;

use App\Enums\PlaceCategory;
use App\Enums\PlaceSource;
use App\Enums\PlaceStatus;
use App\Models\Place;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Place>
 */
class PlaceFactory extends Factory
{
    /**
     * Define the model's default state: a verified, public, manually added place in Dhaka.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = rtrim(fake()->unique()->sentence(3), '.');

        return [
            'name_bn' => 'স্থান '.fake()->unique()->numerify('####'),
            'name_en' => $name,
            'slug' => fake()->unique()->slug(3),
            'category' => fake()->randomElement(PlaceCategory::cases()),
            'address' => fake()->streetAddress(),
            'latitude' => fake()->randomFloat(6, 23.70, 23.90),
            'longitude' => fake()->randomFloat(6, 90.35, 90.45),
            'district_id' => null,
            'upazila_id' => null,
            'area_id' => null,
            'source' => PlaceSource::Manual,
            'source_note' => null,
            'submitter_note' => null,
            'status' => PlaceStatus::Verified,
            'is_public' => true,
            'rejection_reason' => null,
            'submitted_by' => null,
            'verified_by' => null,
            'verified_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => PlaceStatus::Pending, 'verified_at' => null, 'verified_by' => null]);
    }

    public function verified(): static
    {
        return $this->state(['status' => PlaceStatus::Verified, 'verified_at' => now()]);
    }

    public function rejected(string $reason = 'Not a public landmark.'): static
    {
        return $this->state(['status' => PlaceStatus::Rejected, 'rejection_reason' => $reason, 'verified_at' => null]);
    }

    public function archived(): static
    {
        return $this->state(['status' => PlaceStatus::Archived]);
    }

    public function hidden(): static
    {
        return $this->state(['is_public' => false]);
    }

    public function category(PlaceCategory $category): static
    {
        return $this->state(['category' => $category]);
    }

    /**
     * A pending suggestion from a user.
     */
    public function suggestedBy(?User $user = null): static
    {
        return $this->pending()->state(fn (): array => [
            'source' => PlaceSource::UserSubmitted,
            'submitted_by' => $user?->getKey() ?? User::factory()->approved(),
        ]);
    }

    public function at(float $latitude, float $longitude): static
    {
        return $this->state(['latitude' => $latitude, 'longitude' => $longitude]);
    }
}
