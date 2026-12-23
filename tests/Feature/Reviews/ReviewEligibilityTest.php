<?php

use App\Models\Review;
use App\Models\User;
use App\Services\Reviews\ReviewEligibility;
use App\Services\Settings;

require_once __DIR__.'/Helpers.php';

beforeEach(function (): void {
    $this->seller = reviewSeller();
    $this->buyer = reviewBuyer();
    $this->eligibility = fn (?User $reviewer = null, ?User $seller = null) => app(ReviewEligibility::class)->check($reviewer ?? $this->buyer, $seller ?? $this->seller);
});

it('allows a buyer who sent an inquiry to the seller', function (): void {
    $inquiry = reviewInquiry($this->buyer, $this->seller);

    $result = ($this->eligibility)();

    expect($result->eligible)->toBeTrue()->and($result->interaction->is($inquiry))->toBeTrue();
});

it('allows a buyer whose visit was accepted or completed', function (string $state): void {
    $visit = reviewVisit($this->buyer, $this->seller, $state);

    $result = ($this->eligibility)();

    expect($result->eligible)->toBeTrue()->and($result->interaction->is($visit))->toBeTrue();
})->with(['accepted', 'completed']);

it('refuses a visit that was not accepted', function (string $state): void {
    reviewVisit($this->buyer, $this->seller, $state);

    expect(($this->eligibility)()->reason)->toBe('no_interaction');
})->with(['pending', 'rejected']);

it('refuses without any recorded interaction', function (): void {
    expect(($this->eligibility)()->reason)->toBe('no_interaction');
});

it('refuses someone who only talked to a different seller', function (): void {
    reviewInquiry($this->buyer, reviewSeller(['name' => 'Other Seller']));

    expect(($this->eligibility)()->reason)->toBe('no_interaction');
});

it('refuses when the last interaction is older than the window', function (): void {
    reviewInquiry($this->buyer, $this->seller, daysAgo: 120);

    expect(($this->eligibility)()->reason)->toBe('expired');

    reviewsOn(['eligibility_days' => 200]);
    app(Settings::class)->forget();

    expect(($this->eligibility)()->eligible)->toBeTrue();
});

it('counts a visit from its response date, not only its creation', function (): void {
    $visit = reviewVisit($this->buyer, $this->seller, 'accepted', daysAgo: 150);
    $visit->forceFill(['responded_at' => now()->subDays(2)])->save();

    expect(($this->eligibility)()->eligible)->toBeTrue();
});

it('refuses a seller reviewing themselves', function (): void {
    reviewInquiry($this->seller, $this->seller);

    expect(($this->eligibility)($this->seller)->reason)->toBe('self');
});

it('refuses accounts that are not approved', function (string $state): void {
    $user = User::factory()->{$state}()->buyer()->create();
    reviewInquiry($user, $this->seller);

    expect(($this->eligibility)($user)->reason)->toBe('inactive');
})->with(['pending', 'suspended', 'blocked', 'rejected']);

it('refuses a seller who has no public profile', function (): void {
    $gone = User::factory()->suspended()->seller()->create();
    reviewInquiry($this->buyer, $gone);

    expect(($this->eligibility)($this->buyer, $gone)->reason)->toBe('unavailable');
});

it('refuses a second review for the same interaction but offers the next one', function (): void {
    $first = reviewInquiry($this->buyer, $this->seller, daysAgo: 5);
    Review::factory()->create(['reviewer_id' => $this->buyer->id, 'seller_id' => $this->seller->id, 'inquiry_id' => $first->id]);

    expect(($this->eligibility)()->reason)->toBe('already_reviewed');

    $second = reviewInquiry($this->buyer, $this->seller, daysAgo: 1);

    expect(($this->eligibility)()->interaction->is($second))->toBeTrue();
});

it('also treats a reviewed visit as used', function (): void {
    $visit = reviewVisit($this->buyer, $this->seller);
    Review::factory()->create(['reviewer_id' => $this->buyer->id, 'seller_id' => $this->seller->id, 'inquiry_id' => null, 'visit_request_id' => $visit->id]);

    expect(($this->eligibility)()->reason)->toBe('already_reviewed');
});

it('needs the configured number of interactions', function (): void {
    reviewsOn(['min_interactions' => 2]);
    reviewInquiry($this->buyer, $this->seller);

    expect(($this->eligibility)()->reason)->toBe('not_enough');

    reviewVisit($this->buyer, $this->seller);

    expect(($this->eligibility)()->eligible)->toBeTrue();
});
