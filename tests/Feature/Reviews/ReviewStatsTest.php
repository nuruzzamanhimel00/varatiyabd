<?php

use App\Enums\ReviewStatus;
use App\Models\User;
use App\Services\Reviews\ReviewStats;
use App\Support\PropertyUrl;
use App\Support\SellerUrl;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/../Discovery/helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
    $this->seller = reviewSeller();
    $this->stats = app(ReviewStats::class);
});

it('averages approved reviews only', function (): void {
    storedReview($this->seller, 'approved', ['rating' => 5]);
    storedReview($this->seller, 'approved', ['rating' => 4]);
    storedReview($this->seller, 'approved', ['rating' => 4]);
    storedReview($this->seller, 'pending', ['rating' => 1]);
    storedReview($this->seller, 'rejected', ['rating' => 1]);
    storedReview($this->seller, 'hidden', ['rating' => 1]);
    storedReview(reviewSeller(['name' => 'Other One']), 'approved', ['rating' => 1]);

    $summary = $this->stats->forSeller($this->seller->id);

    expect($summary['count'])->toBe(3)
        ->and($summary['average'])->toBe(4.3)
        ->and($summary['distribution'])->toEqual([5 => 1, 4 => 2, 3 => 0, 2 => 0, 1 => 0]);
});

it('is empty without reviews', function (): void {
    expect($this->stats->forSeller($this->seller->id))->toEqual(['average' => 0.0, 'count' => 0, 'distribution' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]]);
});

it('caches the summary and drops the cache whenever a review changes', function (): void {
    $review = storedReview($this->seller, 'approved', ['rating' => 5]);

    expect($this->stats->forSeller($this->seller->id)['count'])->toBe(1);

    // A raw write behind the model's back keeps the cached value ...
    DB::table('reviews')->where('id', $review->id)->update(['status' => 'hidden']);
    expect($this->stats->forSeller($this->seller->id)['count'])->toBe(1);

    // ... while any model save refreshes it.
    $review->refresh()->forceFill(['status' => ReviewStatus::Hidden])->save();
    expect($this->stats->forSeller($this->seller->id)['count'])->toBe(0);

    $review->forceFill(['status' => ReviewStatus::Approved])->save();
    expect($this->stats->forSeller($this->seller->id)['count'])->toBe(1);

    $review->delete();
    expect($this->stats->forSeller($this->seller->id)['count'])->toBe(0);
});

it('updates the public numbers when a moderator hides a review', function (): void {
    reviewsOn();
    publicListing(['user_id' => $this->seller->id]);
    $review = storedReview($this->seller, 'approved', ['rating' => 3]);
    $admin = User::factory()->approved()->admin()->create();

    $this->get('/sellers/'.SellerUrl::segment($this->seller))->assertInertia(fn (AssertableInertia $page) => $page->where('reviews.summary.count', 1));

    $this->actingAs($admin)->post("/admin/reviews/{$review->id}/hide");

    $this->get('/sellers/'.SellerUrl::segment($this->seller))->assertInertia(fn (AssertableInertia $page) => $page->where('reviews.summary.count', 0));
});

describe('structured data', function (): void {
    beforeEach(function (): void {
        reviewsOn();
        publicListing(['user_id' => $this->seller->id]);
    });

    it('adds aggregateRating to the seller profile only, from the approved reviews shown on the page', function (): void {
        storedReview($this->seller, 'approved', ['rating' => 5]);
        storedReview($this->seller, 'approved', ['rating' => 4]);
        storedReview($this->seller, 'pending', ['rating' => 1]);

        $response = $this->get('/sellers/'.SellerUrl::segment($this->seller))->assertOk();
        $jsonLd = $response->viewData('page')['props']['seo']['json_ld'];

        expect($jsonLd['@type'])->toBe('ProfilePage')
            ->and($jsonLd['mainEntity']['aggregateRating'])->toEqual([
                '@type' => 'AggregateRating',
                'ratingValue' => 4.5,
                'reviewCount' => 2,
                'bestRating' => 5,
                'worstRating' => 1,
            ])
            ->and(json_encode($jsonLd))->not->toContain('"review"');

        $response->assertInertia(fn (AssertableInertia $page) => $page->where('reviews.summary.count', 2));
    });

    it('omits aggregateRating when no approved review exists', function (): void {
        storedReview($this->seller, 'pending');

        $jsonLd = $this->get('/sellers/'.SellerUrl::segment($this->seller))->viewData('page')['props']['seo']['json_ld'];

        expect(json_encode($jsonLd))->not->toContain('aggregateRating');
    });

    it('never puts review data into a listing page structured data', function (): void {
        storedReview($this->seller, 'approved');
        $property = publicListing(['user_id' => $this->seller->id]);

        $page = $this->get(PropertyUrl::url($property, false))->assertOk()->viewData('page')['props'];

        expect(json_encode($page['seo']['json_ld'] ?? []))->not->toContain('aggregateRating')->and(json_encode($page['seo']['json_ld'] ?? []))->not->toContain('Review');
    });
});
