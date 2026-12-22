<?php

namespace Database\Factories;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyReport>
 */
class PropertyReportFactory extends Factory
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
            'reporter_id' => User::factory()->buyer(),
            'reason' => fake()->randomElement(ReportReason::cases()),
            'details' => null,
            'status' => ReportStatus::Open,
        ];
    }

    /**
     * Mark the report as resolved by an admin.
     */
    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReportStatus::Resolved,
            'handled_by' => User::factory()->admin(),
            'resolved_at' => now(),
            'resolution_note' => 'Checked and resolved.',
        ]);
    }
}
