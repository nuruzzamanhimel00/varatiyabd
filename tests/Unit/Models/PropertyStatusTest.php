<?php

use App\Enums\PropertyStatus;

it('allows exactly the documented transitions', function (PropertyStatus $from, array $allowed) {
    foreach (PropertyStatus::cases() as $to) {
        expect($from->canTransitionTo($to))
            ->toBe(in_array($to, $allowed, true), "{$from->value} -> {$to->value}");
    }
})->with([
    'draft' => [PropertyStatus::Draft, [PropertyStatus::Pending, PropertyStatus::Archived]],
    'pending' => [PropertyStatus::Pending, [
        PropertyStatus::Approved, PropertyStatus::Rejected, PropertyStatus::ChangesRequested,
        PropertyStatus::Draft, PropertyStatus::Archived,
    ]],
    'changes requested' => [PropertyStatus::ChangesRequested, [PropertyStatus::Pending, PropertyStatus::Draft, PropertyStatus::Archived]],
    'rejected' => [PropertyStatus::Rejected, [PropertyStatus::Pending, PropertyStatus::Draft, PropertyStatus::Archived]],
    'approved' => [PropertyStatus::Approved, [
        PropertyStatus::Rented, PropertyStatus::Unavailable, PropertyStatus::Expired,
        PropertyStatus::Pending, PropertyStatus::Archived,
    ]],
    'rented' => [PropertyStatus::Rented, [PropertyStatus::Approved, PropertyStatus::Archived]],
    'unavailable' => [PropertyStatus::Unavailable, [PropertyStatus::Approved, PropertyStatus::Archived]],
    'expired' => [PropertyStatus::Expired, [PropertyStatus::Pending, PropertyStatus::Archived]],
    'archived' => [PropertyStatus::Archived, [PropertyStatus::Draft]],
]);

it('never allows a status to transition to itself', function (PropertyStatus $status) {
    expect($status->canTransitionTo($status))->toBeFalse();
})->with(PropertyStatus::cases());

it('requires moderation before a listing can go live', function () {
    expect(PropertyStatus::Draft->canTransitionTo(PropertyStatus::Approved))->toBeFalse()
        ->and(PropertyStatus::Rejected->canTransitionTo(PropertyStatus::Approved))->toBeFalse()
        ->and(PropertyStatus::Expired->canTransitionTo(PropertyStatus::Approved))->toBeFalse();
});

it('treats only approved listings as publicly visible', function (PropertyStatus $status) {
    expect($status->isPubliclyVisible())->toBe($status === PropertyStatus::Approved);
})->with(PropertyStatus::cases());

it('exposes an english label for every status', function (PropertyStatus $status) {
    expect($status->label())->toBeString()->not->toBeEmpty();
})->with(PropertyStatus::cases());
