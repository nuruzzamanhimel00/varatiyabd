<?php

namespace Database\Factories;

use App\Enums\ReviewStatus;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * Define the model's default state: a pending review backed by a real
     * inquiry between the reviewer and the seller.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reviewer_id' => User::factory()->buyer(),
            'seller_id' => User::factory()->seller(),
            'inquiry_id' => fn (array $attributes) => Inquiry::factory()->create([
                'buyer_id' => $attributes['reviewer_id'],
                'seller_id' => $attributes['seller_id'],
                'property_id' => Property::factory()->create(['user_id' => $attributes['seller_id']])->getKey(),
            ])->getKey(),
            'rating' => fake()->numberBetween(1, 5),
            'title' => null,
            'body' => 'The owner replied quickly and the flat matched the photos.',
            'locale' => 'en',
            'status' => ReviewStatus::Pending,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ReviewStatus::Pending]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReviewStatus::Approved,
            'published_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReviewStatus::Rejected,
            'moderated_at' => now(),
            'moderation_note' => 'Does not follow the guidelines.',
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReviewStatus::Hidden,
            'published_at' => now(),
            'moderated_at' => now(),
        ]);
    }

    public function rating(int $rating): static
    {
        return $this->state(fn (array $attributes) => ['rating' => $rating]);
    }
}
