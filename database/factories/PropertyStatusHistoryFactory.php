<?php

namespace Database\Factories;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\PropertyStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyStatusHistory>
 */
class PropertyStatusHistoryFactory extends Factory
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
            'from_status' => PropertyStatus::Draft,
            'to_status' => PropertyStatus::Pending,
            'changed_by' => User::factory(),
            'note' => null,
            'is_internal' => false,
        ];
    }

    /**
     * Mark the entry as visible to admins only.
     */
    public function internal(): static
    {
        return $this->state(['is_internal' => true]);
    }
}
