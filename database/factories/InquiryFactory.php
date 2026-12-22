<?php

namespace Database\Factories;

use App\Enums\InquiryContactType;
use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inquiry>
 */
class InquiryFactory extends Factory
{
    /**
     * Define the model's default state. The seller is the property's owner.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'seller_id' => fn (array $attributes) => Property::query()->whereKey($attributes['property_id'])->firstOrFail()->user_id,
            'buyer_id' => User::factory()->buyer(),
            'contact_type' => InquiryContactType::Form,
            'message' => 'আমি বাসাটি দেখতে চাই। কখন আসতে পারি?',
            'status' => InquiryStatus::New,
            'contacted_at' => null,
        ];
    }

    public function viewed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InquiryStatus::Viewed,
            'viewed_at' => now(),
        ]);
    }

    public function contacted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InquiryStatus::Contacted,
            'contacted_at' => now(),
        ]);
    }
}
