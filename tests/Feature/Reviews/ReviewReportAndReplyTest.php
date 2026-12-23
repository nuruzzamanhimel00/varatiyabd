<?php

use App\Enums\ReviewReportStatus;
use App\Models\Review;
use App\Models\ReviewReport;
use App\Support\SellerUrl;
use Inertia\Testing\AssertableInertia;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/../Discovery/helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
    reviewsOn();
    $this->seller = reviewSeller();
    $this->review = storedReview($this->seller, 'approved');
    $this->reader = reviewBuyer(['name' => 'Salma Akter']);
});

it('lets a signed-in user report a public review once', function (): void {
    $this->actingAs($this->reader)->post("/reviews/{$this->review->id}/report", ['reason' => 'spam', 'note' => '<b>Looks</b> like an ad'])
        ->assertRedirect()->assertSessionHas('success', __('reviews.flash.reported'));

    $report = ReviewReport::query()->sole();

    expect($report->status)->toBe(ReviewReportStatus::Open)
        ->and($report->reporter_id)->toBe($this->reader->id)
        ->and($report->note)->toBe('Looks like an ad');

    $this->actingAs($this->reader)->post("/reviews/{$this->review->id}/report", ['reason' => 'fake'])
        ->assertSessionHasErrors('reason');

    expect(ReviewReport::query()->count())->toBe(1);
});

it('validates the report reason', function (): void {
    $this->actingAs($this->reader)->post("/reviews/{$this->review->id}/report", [])->assertSessionHasErrors('reason');
    $this->actingAs($this->reader)->post("/reviews/{$this->review->id}/report", ['reason' => 'nonsense'])->assertSessionHasErrors('reason');
});

it('does not let the author or the reviewed seller report the review', function (): void {
    $this->actingAs($this->review->reviewer)->post("/reviews/{$this->review->id}/report", ['reason' => 'spam'])->assertForbidden();
    $this->actingAs($this->seller)->post("/reviews/{$this->review->id}/report", ['reason' => 'spam'])->assertForbidden();

    expect(ReviewReport::query()->count())->toBe(0);
});

it('answers 404 for reports on reviews that are not public', function (string $state): void {
    $review = storedReview($this->seller, $state);

    $this->actingAs($this->reader)->post("/reviews/{$review->id}/report", ['reason' => 'spam'])->assertNotFound();
})->with(['pending', 'rejected', 'hidden']);

it('rate limits reports in a named bucket', function (): void {
    for ($attempt = 1; $attempt <= 10; $attempt++) {
        $this->actingAs($this->reader)->post("/reviews/{$this->review->id}/report", [])->assertSessionHasErrors('reason');
    }

    $this->actingAs($this->reader)->post("/reviews/{$this->review->id}/report", ['reason' => 'spam'])->assertStatus(429);
});

it('flags reviews the viewer can report on the seller profile', function (): void {
    publicListing(['user_id' => $this->seller->id]);

    $this->actingAs($this->reader)->get('/sellers/'.SellerUrl::segment($this->seller))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('reviews.list.data.0.can_report', true)
        ->where('reviews.list.data.0.is_mine', false));

    $this->actingAs($this->review->reviewer)->get('/sellers/'.SellerUrl::segment($this->seller))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('reviews.list.data.0.can_report', false)
        ->where('reviews.list.data.0.is_mine', true));
});

describe('seller reply', function (): void {
    it('lists approved and hidden reviews about the seller only', function (): void {
        storedReview($this->seller, 'pending');
        storedReview($this->seller, 'hidden');
        storedReview(reviewSeller(['name' => 'Someone Else']), 'approved');

        $this->actingAs($this->seller)->get('/my-reviews')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dashboard/reviews/index')
            ->has('reviews.data', 2)
            ->where('summary.count', 1));
    });

    it('lets the seller reply once, as plain text', function (): void {
        $this->actingAs($this->seller)->post("/my-reviews/{$this->review->id}/reply", ['body' => '<i>Thank</i> you <script>x</script>'])
            ->assertRedirect()->assertSessionHas('success');

        $review = $this->review->fresh();

        expect($review->seller_reply)->toBe('Thank you x')->and($review->seller_replied_at)->not->toBeNull();

        $this->actingAs($this->seller)->post("/my-reviews/{$this->review->id}/reply", ['body' => 'Second reply'])->assertForbidden();

        expect($this->review->fresh()->seller_reply)->toBe('Thank you x');
    });

    it('validates the reply and keeps other sellers out', function (): void {
        $this->actingAs($this->seller)->post("/my-reviews/{$this->review->id}/reply", ['body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($this->seller)->post("/my-reviews/{$this->review->id}/reply", ['body' => str_repeat('a', 1001)])->assertSessionHasErrors('body');

        $other = reviewSeller(['name' => 'Other Seller']);
        $this->actingAs($other)->post("/my-reviews/{$this->review->id}/reply", ['body' => 'Not mine'])->assertForbidden();

        expect($this->review->fresh()->seller_reply)->toBeNull();
    });

    it('does not allow replying to a review that is not public', function (): void {
        $pending = storedReview($this->seller, 'pending');

        $this->actingAs($this->seller)->post("/my-reviews/{$pending->id}/reply", ['body' => 'Hello'])->assertForbidden();
    });

    it('shows the reply on the public profile', function (): void {
        publicListing(['user_id' => $this->seller->id]);
        $this->review->forceFill(['seller_reply' => 'Thank you for the kind words.', 'seller_replied_at' => now()])->save();

        $this->get('/sellers/'.SellerUrl::segment($this->seller))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reviews.list.data.0.reply.body', 'Thank you for the kind words.'));
    });
});

it('has a factory that builds consistent rows', function (): void {
    $review = Review::factory()->create();

    expect($review->inquiry->buyer_id)->toBe($review->reviewer_id)->and($review->inquiry->seller_id)->toBe($review->seller_id);
});
