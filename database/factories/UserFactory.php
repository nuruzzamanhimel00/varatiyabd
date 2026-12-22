<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * Users are approved by default so they can sign in; use the status
     * states to build accounts in other moderation states.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'phone' => '01'.fake()->numberBetween(3, 9).fake()->unique()->numerify('########'),
            'password' => static::$password ??= Hash::make('password'),
            'status' => UserStatus::Approved,
            'locale' => 'bn',
            'approved_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Approved,
            'approved_at' => now(),
            'status_reason' => null,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Pending,
            'approved_at' => null,
        ]);
    }

    public function rejected(string $reason = 'Documents could not be verified.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Rejected,
            'approved_at' => null,
            'status_reason' => $reason,
        ]);
    }

    public function suspended(string $reason = 'Suspended pending investigation.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Suspended,
            'status_reason' => $reason,
        ]);
    }

    public function blocked(string $reason = 'Blocked for violating the terms of use.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Blocked,
            'status_reason' => $reason,
        ]);
    }

    /**
     * Indicate that an admin has verified the user (the "Admin Verified" badge).
     */
    public function adminVerified(): static
    {
        return $this->state(fn (array $attributes) => [
            'admin_verified_at' => now(),
        ]);
    }

    public function admin(): static
    {
        return $this->withRole(UserRole::Admin);
    }

    public function seller(): static
    {
        return $this->withRole(UserRole::Seller);
    }

    public function buyer(): static
    {
        return $this->withRole(UserRole::Buyer);
    }

    /**
     * Attach a role once the user has been created.
     */
    public function withRole(UserRole $role): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole($role));
    }
}
