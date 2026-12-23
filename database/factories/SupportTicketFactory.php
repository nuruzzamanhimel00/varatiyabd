<?php

namespace Database\Factories;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportTicket>
 */
class SupportTicketFactory extends Factory
{
    /**
     * Define the model's default state. Number, year and sequence are
     * generated together so the unique indexes hold.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = (int) now()->format('Y');
        $sequence = $this->nextSequence($year);

        return [
            'number' => sprintf('TKT-%d-%05d', $year, $sequence),
            'year' => $year,
            'sequence' => $sequence,
            'user_id' => User::factory()->buyer(),
            'category' => fake()->randomElement(TicketCategory::cases()),
            'subject' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'priority' => TicketPriority::Normal,
            'status' => TicketStatus::Open,
            'last_reply_at' => now(),
        ];
    }

    public function status(TicketStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'closed_at' => $status === TicketStatus::Closed ? now() : null,
        ]);
    }

    public function inProgress(): static
    {
        return $this->status(TicketStatus::InProgress)->assigned();
    }

    public function waitingForUser(): static
    {
        return $this->status(TicketStatus::WaitingForUser);
    }

    public function resolved(): static
    {
        return $this->status(TicketStatus::Resolved);
    }

    public function closed(): static
    {
        return $this->status(TicketStatus::Closed);
    }

    public function priority(TicketPriority $priority): static
    {
        return $this->state(fn (array $attributes) => ['priority' => $priority]);
    }

    public function assigned(?User $admin = null): static
    {
        return $this->state(fn (array $attributes) => [
            'assigned_admin_id' => $admin?->getKey() ?? User::factory()->admin(),
        ]);
    }

    /**
     * Highest sequence of the year in the database or already handed out by this
     * factory (`count(n)->create()` builds all definitions before saving any row).
     */
    private function nextSequence(int $year): int
    {
        static $handedOut = [];

        $next = max((int) SupportTicket::query()->where('year', $year)->max('sequence'), $handedOut[$year] ?? 0) + 1;
        $handedOut[$year] = $next;

        return $next;
    }
}
