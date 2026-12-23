<?php

namespace Database\Factories;

use App\Enums\EmailLogStatus;
use App\Models\EmailLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailLog>
 */
class EmailLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'notification_id' => fake()->uuid(),
            'user_id' => null,
            'recipient' => fake()->safeEmail(),
            'type' => 'property.approved',
            'subject' => fake()->sentence(4),
            'locale' => 'bn',
            'status' => EmailLogStatus::Sent,
            'error' => null,
            'sent_at' => now(),
        ];
    }

    public function failed(string $error = 'Connection refused'): static
    {
        return $this->state(fn (): array => [
            'status' => EmailLogStatus::Failed,
            'error' => $error,
            'sent_at' => null,
        ]);
    }
}
