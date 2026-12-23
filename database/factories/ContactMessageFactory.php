<?php

namespace Database\Factories;

use App\Enums\ContactMessageStatus;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => null,
            'subject' => fake()->sentence(4),
            'message' => fake()->paragraph(),
            'user_id' => null,
            'status' => ContactMessageStatus::New,
            'ip_hash' => hash('sha256', fake()->ipv4()),
        ];
    }

    public function read(): static
    {
        return $this->handled(ContactMessageStatus::Read);
    }

    public function replied(): static
    {
        return $this->handled(ContactMessageStatus::Replied);
    }

    public function archived(): static
    {
        return $this->handled(ContactMessageStatus::Archived);
    }

    /**
     * A message sent while signed in.
     */
    public function fromUser(?User $user = null): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user?->getKey() ?? User::factory(),
        ]);
    }

    /**
     * A message with a stored file (the file itself must be put on the disk by the test).
     */
    public function withAttachment(string $name = 'screenshot.png', string $mime = 'image/png'): static
    {
        return $this->state(fn (array $attributes) => [
            'attachment_path' => 'contact-attachments/'.fake()->uuid().'.png',
            'attachment_name' => $name,
            'attachment_mime' => $mime,
            'attachment_size' => 1024,
        ]);
    }

    private function handled(ContactMessageStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'handled_by' => User::factory()->admin(),
            'handled_at' => now(),
        ]);
    }
}
