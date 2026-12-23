<?php

namespace Database\Factories;

use App\Enums\VisitStatus;
use App\Models\Property;
use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitRequest>
 */
class VisitRequestFactory extends Factory
{
    /**
     * Define the model's default state. The seller is the property's owner and
     * the visit is a few days ahead.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'seller_id' => fn (array $attributes) => Property::query()->whereKey($attributes['property_id'])->firstOrFail()->user_id,
            'buyer_id' => User::factory()->buyer(),
            'preferred_date' => now('Asia/Dhaka')->addDays(3)->toDateString(),
            'preferred_time' => '11:00',
            'message' => 'আমি বাসাটি সরাসরি দেখতে চাই।',
            'buyer_phone' => null,
            'status' => VisitStatus::Pending,
        ];
    }

    public function withBuyerPhone(string $phone = '01712345678'): static
    {
        return $this->state(fn (array $attributes) => ['buyer_phone' => $phone]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VisitStatus::Accepted,
            'responded_at' => now(),
        ]);
    }

    public function rejected(string $note = 'Not available that week.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VisitStatus::Rejected,
            'seller_note' => $note,
            'responded_at' => now(),
        ]);
    }

    public function rescheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VisitStatus::Rescheduled,
            'suggested_date' => now('Asia/Dhaka')->addDays(5)->toDateString(),
            'suggested_time' => '16:00',
            'responded_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VisitStatus::Completed,
            'responded_at' => now()->subDay(),
            'completed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VisitStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }
}
