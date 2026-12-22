<?php

use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates an approved, verified admin', function (): void {
    $this->artisan('varatiya:create-admin')
        ->expectsQuestion('Name', 'Site Admin')
        ->expectsQuestion('Email', 'Admin@Example.com')
        ->expectsQuestion('Password', 'a-strong-pass-1')
        ->expectsQuestion('Confirm password', 'a-strong-pass-1')
        ->assertSuccessful();

    $admin = User::firstWhere('email', 'admin@example.com');

    expect($admin)->not->toBeNull()
        ->and($admin->status)->toBe(UserStatus::Approved)
        ->and($admin->isAdmin())->toBeTrue()
        ->and($admin->hasVerifiedEmail())->toBeTrue()
        ->and($admin->approved_at)->not->toBeNull()
        ->and(Hash::check('a-strong-pass-1', $admin->password))->toBeTrue();
    expect(ActivityLog::where('action', 'user.admin_created')->count())->toBe(1);
});

it('refuses mismatching passwords', function (): void {
    $this->artisan('varatiya:create-admin')
        ->expectsQuestion('Name', 'Site Admin')
        ->expectsQuestion('Email', 'admin@example.com')
        ->expectsQuestion('Password', 'a-strong-pass-1')
        ->expectsQuestion('Confirm password', 'different-pass-2')
        ->assertFailed();

    expect(User::count())->toBe(0);
});

it('refuses a duplicate email', function (): void {
    User::factory()->create(['email' => 'admin@example.com']);

    $this->artisan('varatiya:create-admin')
        ->expectsQuestion('Name', 'Site Admin')
        ->expectsQuestion('Email', 'admin@example.com')
        ->assertFailed();

    expect(User::count())->toBe(1)->and(User::first()->isAdmin())->toBeFalse();
});
