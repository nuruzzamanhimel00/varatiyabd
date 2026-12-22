<?php

use App\Enums\UserRole;
use App\Models\Property;
use App\Models\User;
use Tests\Feature\Properties\PropertyFixtures;

it('lets only the owner act on their own listing', function (string $ability, string $state): void {
    $owner = PropertyFixtures::seller();
    $other = PropertyFixtures::seller();
    $buyer = User::factory()->approved()->buyer()->create();
    $admin = PropertyFixtures::admin();
    $property = PropertyFixtures::listing($owner, $state);

    expect($owner->can($ability, $property))->toBeTrue()
        ->and($other->can($ability, $property))->toBeFalse()
        ->and($buyer->can($ability, $property))->toBeFalse()
        ->and($admin->can($ability, $property))->toBeFalse();
})->with([
    'update draft' => ['update', 'draft'],
    'update approved' => ['update', 'approved'],
    'update rented' => ['update', 'rented'],
    'submit draft' => ['submit', 'draft'],
    'renew approved' => ['renew', 'approved'],
    'renew expired' => ['renew', 'expired'],
    'mark rented' => ['markRented', 'approved'],
    'mark unavailable' => ['markUnavailable', 'approved'],
    'reactivate rented' => ['reactivate', 'rented'],
    'delete draft' => ['delete', 'draft'],
    'manage images' => ['manageImages', 'draft'],
]);

it('denies guests everything', function (): void {
    $property = PropertyFixtures::listing(PropertyFixtures::seller());

    foreach (['update', 'submit', 'delete', 'view'] as $ability) {
        expect(Gate::forUser(null)->allows($ability, $property))->toBeFalse();
    }
});

it('blocks owner actions in the wrong status', function (string $ability, string $state): void {
    $owner = PropertyFixtures::seller();

    expect($owner->can($ability, PropertyFixtures::listing($owner, $state)))->toBeFalse();
})->with([
    'edit pending' => ['update', 'pending'],
    'edit expired' => ['update', 'expired'],
    'submit approved' => ['submit', 'approved'],
    'submit pending' => ['submit', 'pending'],
    'rent a draft' => ['markRented', 'draft'],
    'reactivate approved' => ['reactivate', 'approved'],
    'renew draft' => ['renew', 'draft'],
]);

it('nobody edits an archived listing', function (): void {
    $owner = PropertyFixtures::seller();
    $property = PropertyFixtures::listing($owner, 'draft', attributes: ['status' => 'archived']);

    expect($owner->can('update', $property))->toBeFalse()
        ->and($owner->can('delete', $property))->toBeFalse()
        ->and(PropertyFixtures::admin()->can('update', $property))->toBeFalse();
});

it('limits moderation to admins and never self moderation', function (): void {
    $owner = PropertyFixtures::seller();
    $admin = PropertyFixtures::admin();
    $pending = PropertyFixtures::listing($owner, 'pending');

    expect($admin->can('approve', $pending))->toBeTrue()
        ->and($admin->can('reject', $pending))->toBeTrue()
        ->and($admin->can('requestChanges', $pending))->toBeTrue()
        ->and($admin->can('addNote', $pending))->toBeTrue()
        ->and($owner->can('approve', $pending))->toBeFalse()
        ->and($owner->can('addNote', $pending))->toBeFalse();

    $admin->assignRole(UserRole::Seller);
    $own = PropertyFixtures::listing($admin, 'pending');

    expect($admin->can('approve', $own))->toBeFalse();
});

it('only approves listings that are pending', function (): void {
    $admin = PropertyFixtures::admin();

    expect($admin->can('approve', PropertyFixtures::listing(PropertyFixtures::seller(), 'draft')))->toBeFalse()
        ->and($admin->can('approve', PropertyFixtures::listing(PropertyFixtures::seller(), 'approved')))->toBeFalse();
});

it('keeps sellers without the seller role from creating listings', function (): void {
    expect(User::factory()->approved()->buyer()->create()->can('create', Property::class))->toBeFalse()
        ->and(PropertyFixtures::seller()->can('create', Property::class))->toBeTrue();
});
