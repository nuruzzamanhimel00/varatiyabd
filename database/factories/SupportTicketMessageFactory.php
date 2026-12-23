<?php

namespace Database\Factories;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportTicketMessage>
 */
class SupportTicketMessageFactory extends Factory
{
    /**
     * Define the model's default state: a reply from the ticket's owner.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_id' => SupportTicket::factory(),
            'user_id' => fn (array $attributes) => SupportTicket::query()->whereKey($attributes['ticket_id'])->firstOrFail()->user_id,
            'body' => fake()->paragraph(),
            'is_internal' => false,
        ];
    }

    /**
     * An admin-only note.
     */
    public function internal(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => User::factory()->admin(),
            'is_internal' => true,
        ]);
    }

    /**
     * A public reply written by an admin.
     */
    public function fromAdmin(?User $admin = null): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $admin?->getKey() ?? User::factory()->admin(),
        ]);
    }
}
