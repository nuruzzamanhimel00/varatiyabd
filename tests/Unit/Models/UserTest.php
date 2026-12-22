<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Favourite;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('lets one account hold several roles', function () {
    $user = User::factory()->seller()->buyer()->create();

    expect($user->isSeller())->toBeTrue()
        ->and($user->isBuyer())->toBeTrue()
        ->and($user->isAdmin())->toBeFalse()
        ->and($user->roles)->toHaveCount(2);
});

it('attaches the admin role through the admin state', function () {
    $admin = User::factory()->admin()->create();

    expect($admin->isAdmin())->toBeTrue()->and($admin->hasRole(UserRole::Admin))->toBeTrue();
});

it('assigns and removes roles idempotently', function () {
    $user = User::factory()->create();

    $user->assignRole(UserRole::Seller);
    $user->assignRole(UserRole::Seller);

    expect($user->roles()->count())->toBe(1)->and($user->isSeller())->toBeTrue();

    $user->removeRole(UserRole::Seller);

    expect($user->isSeller())->toBeFalse();
});

it('uses the loaded roles relation without extra queries', function () {
    $user = User::factory()->seller()->create()->load('roles');

    DB::enableQueryLog();

    expect($user->isSeller())->toBeTrue()->and($user->isBuyer())->toBeFalse();
    expect(DB::getQueryLog())->toBeEmpty();
});

it('builds users in each moderation status', function (string $state, UserStatus $status) {
    $user = User::factory()->{$state}()->create();

    expect($user->status)->toBe($status)->and($user->isApproved())->toBe($status === UserStatus::Approved);
})->with([
    ['approved', UserStatus::Approved],
    ['pending', UserStatus::Pending],
    ['rejected', UserStatus::Rejected],
    ['suspended', UserStatus::Suspended],
    ['blocked', UserStatus::Blocked],
]);

it('defaults a new account to pending in the bn locale', function () {
    $user = new User;

    expect($user->status)->toBe(UserStatus::Pending)->and($user->locale)->toBe('bn');
});

it('flags admin verified users', function () {
    expect(User::factory()->adminVerified()->create()->isAdminVerified())->toBeTrue()
        ->and(User::factory()->create()->isAdminVerified())->toBeFalse();
});

it('does not mass assign status, roles or approval fields', function () {
    $user = User::query()->create([
        'name' => 'Tester',
        'email' => 'tester@example.test',
        'password' => 'secret-password',
        'status' => 'approved',
        'admin_verified_at' => now(),
        'approved_by' => 1,
    ])->refresh();

    expect($user->status)->toBe(UserStatus::Pending)
        ->and($user->admin_verified_at)->toBeNull()
        ->and($user->approved_by)->toBeNull();
});

it('hides sensitive attributes when serialised', function () {
    $user = User::factory()->suspended()->create();

    expect($user->toArray())->not->toHaveKeys(['password', 'remember_token', 'status_reason', 'approved_by']);
});

it('wires user relationships', function () {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $property = Property::factory()->for($seller, 'owner')->create();
    Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $property->id]);
    Inquiry::factory()->create(['property_id' => $property->id, 'buyer_id' => $buyer->id]);

    expect($seller->properties)->toHaveCount(1)
        ->and($seller->receivedInquiries)->toHaveCount(1)
        ->and($buyer->sentInquiries)->toHaveCount(1)
        ->and($buyer->favourites)->toHaveCount(1)
        ->and($buyer->favouriteProperties->first()->is($property))->toBeTrue();
});
