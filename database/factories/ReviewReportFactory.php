<?php

namespace Database\Factories;

use App\Enums\ReviewReportReason;
use App\Enums\ReviewReportStatus;
use App\Models\Review;
use App\Models\ReviewReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReviewReport>
 */
class ReviewReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'review_id' => Review::factory()->approved(),
            'reporter_id' => User::factory()->buyer(),
            'reason' => fake()->randomElement(ReviewReportReason::cases()),
            'note' => null,
            'status' => ReviewReportStatus::Open,
        ];
    }
}
