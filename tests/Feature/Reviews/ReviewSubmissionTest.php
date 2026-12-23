<?php

use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ReviewNotification;
use App\Services\Reviews\ReviewPresenter;
use App\Services\Reviews\ReviewSubmitter;
use App\Support\SellerUrl;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/../Discovery/helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
    reviewsOn();
    $this->seller = reviewSeller();
    $this->buyer = reviewBuyer();
    $this->inquiry = reviewInquiry($this->buyer, $this->seller);
});

it('stores a pending review tied to the inquiry and the listing', function (): void {
    $this->actingAs($this->buyer)->post(reviewUrl($this->seller), reviewPayload())
        ->assertRedirect()->assertSessionHas('success', __('reviews.flash.submitted'));

    $review = Review::query()->sole();

    expect($review->status)->toBe(ReviewStatus::Pending)
        ->and($review->reviewer_id)->toBe($this->buyer->id)
        ->and($review->seller_id)->toBe($this->seller->id)
        ->and($review->inquiry_id)->toBe($this->inquiry->id)
        ->and($review->property_id)->toBe($this->inquiry->property_id)
        ->and($review->rating)->toBe(5)
        ->and($review->published_at)->toBeNull()
        ->and($review->locale)->toBe('bn');
});

it('stores the visit when that is the qualifying interaction', function (): void {
    $other = reviewBuyer(['name' => 'Salma Akter']);
    $visit = reviewVisit($other, $this->seller);

    $this->actingAs($other)->post(reviewUrl($this->seller), reviewPayload())->assertRedirect();

    expect(Review::query()->sole()->visit_request_id)->toBe($visit->id);
});

it('publishes at once and tells the seller when approval is switched off', function (): void {
    Notification::fake();
    reviewsOn(['require_approval' => false]);

    $this->withSession(['locale' => 'en'])->actingAs($this->buyer)->post(reviewUrl($this->seller, '/en'), reviewPayload())
        ->assertSessionHas('success', __('reviews.flash.published'));

    $review = Review::query()->sole();

    expect($review->status)->toBe(ReviewStatus::Approved)->and($review->published_at)->not->toBeNull()->and($review->locale)->toBe('en');

    Notification::assertSentTo($this->seller, ReviewNotification::class, fn (ReviewNotification $n): bool => $n->type() === 'review.received' && $n->otherName === 'Karim C.');
});

it('does not show a pending review but tells the author it is waiting', function (): void {
    publicListing(['user_id' => $this->seller->id]);
    $this->actingAs($this->buyer)->post(reviewUrl($this->seller), reviewPayload());

    $this->get('/sellers/'.SellerUrl::segment($this->seller))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('reviews.summary.count', 0)->has('reviews.list.data', 0));

    $this->actingAs($this->buyer)->get('/sellers/'.SellerUrl::segment($this->seller))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('reviews.viewer.pending', 1)
        ->where('reviews.viewer.can_review', false)
        ->where('reviews.viewer.reason', 'already_reviewed'));
});

it('validates the rating, the text length and the title', function (array $payload, string $field): void {
    $this->actingAs($this->buyer)->post(reviewUrl($this->seller), reviewPayload($payload))
        ->assertSessionHasErrors($field);

    expect(Review::query()->count())->toBe(0);
})->with([
    'no rating' => [['rating' => null], 'rating'],
    'rating zero' => [['rating' => 0], 'rating'],
    'rating six' => [['rating' => 6], 'rating'],
    'rating text' => [['rating' => 'five'], 'rating'],
    'empty body' => [['body' => ''], 'body'],
    'short body' => [['body' => 'Too short'], 'body'],
    'long body' => [['body' => str_repeat('a', 1501)], 'body'],
    'long title' => [['title' => str_repeat('a', 121)], 'title'],
]);

it('uses the configured minimum length', function (): void {
    reviewsOn(['min_text_length' => 100]);

    $this->actingAs($this->buyer)->post(reviewUrl($this->seller), reviewPayload(['body' => str_repeat('a', 60)]))
        ->assertSessionHasErrors('body');

    expect(session('errors')->first('body'))->toContain('100');
});

it('stores markup as harmless plain text', function (): void {
    $this->actingAs($this->buyer)->post(reviewUrl($this->seller), reviewPayload([
        'title' => '<script>alert(1)</script>Great',
        'body' => '<b>Very</b> good owner <img src=x onerror=alert(1)> and a clear contract, thank you so much.',
    ]));

    $review = Review::query()->sole();

    expect($review->title)->not->toContain('<')->and($review->body)->not->toContain('<')->and($review->body)->not->toContain('onerror=alert(1)>')
        ->and($review->body)->toContain('Very good owner');
});

it('escapes stored text when it is sent to the browser', function (): void {
    $review = storedReview($this->seller, 'approved', ['body' => 'A <script>alert(1)</script> review that was stored by other means.']);
    publicListing(['user_id' => $this->seller->id]);

    $response = $this->get('/sellers/'.SellerUrl::segment($this->seller))->assertOk();

    // Inertia ships text in JSON inside an attribute: nothing is ever an element.
    expect($response->getContent())->not->toContain('<script>alert(1)</script>')
        ->and($response->viewData('page')['props']['reviews']['list']['data'][0]['body'])->toBe($review->body);
});

it('refuses ineligible users with 403 and the reason', function (): void {
    $stranger = reviewBuyer(['name' => 'Stranger Danger']);

    $this->actingAs($stranger)->post(reviewUrl($this->seller), reviewPayload())->assertForbidden();
    $this->actingAs($this->seller)->post(reviewUrl($this->seller), reviewPayload())->assertForbidden();

    expect(Review::query()->count())->toBe(0);
});

it('refuses a duplicate review for the same interaction', function (): void {
    $this->actingAs($this->buyer)->post(reviewUrl($this->seller), reviewPayload())->assertRedirect();
    $this->actingAs($this->buyer)->post(reviewUrl($this->seller), reviewPayload())->assertForbidden();

    expect(Review::query()->count())->toBe(1);
});

it('turns a unique-key race into a validation error, not a 500', function (): void {
    $submitter = app(ReviewSubmitter::class);
    $submitter->submit($this->buyer, $this->seller, $this->inquiry, ['rating' => 4, 'title' => null, 'body' => 'First review text.'], 'en');

    expect(fn () => $submitter->submit($this->buyer, $this->seller, $this->inquiry, ['rating' => 4, 'title' => null, 'body' => 'Second review text.'], 'en'))
        ->toThrow(ValidationException::class);
});

it('answers 404 for a seller that does not exist or has no profile', function (): void {
    $this->actingAs($this->buyer)->post('/sellers/999999/reviews', reviewPayload())->assertNotFound();
    $this->actingAs($this->buyer)->post('/sellers/abc/reviews', reviewPayload())->assertNotFound();
});

it('blocks blocked or suspended reviewers at the status gate', function (string $state): void {
    $user = User::factory()->{$state}()->buyer()->create();
    reviewInquiry($user, $this->seller);

    $this->actingAs($user)->post(reviewUrl($this->seller), reviewPayload())->assertRedirect('/account/status');

    expect(Review::query()->count())->toBe(0);
})->with(['suspended', 'blocked']);

it('rate limits writing in a named bucket', function (): void {
    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->actingAs($this->buyer)->post(reviewUrl($this->seller), reviewPayload(['body' => 'x']))->assertSessionHasErrors('body');
    }

    $this->actingAs($this->buyer)->post(reviewUrl($this->seller), reviewPayload())->assertStatus(429);

    expect(Review::query()->count())->toBe(0)
        ->and(collect(app('router')->getRoutes()->getByName('reviews.store')->gatherMiddleware())->contains('throttle:5,60,reviews-write'))->toBeTrue();
});

it('shows reviewers only as first name and initial', function (string $name, string $shown): void {
    expect(ReviewPresenter::displayName($name))->toBe($shown);
})->with([
    ['Karim Hossain Chowdhury', 'Karim C.'],
    ['Rahim Uddin', 'Rahim U.'],
    ['  Salma   Akter ', 'Salma A.'],
    ['Madonna', 'Madonna'],
    ['নুরুজ্জামান খান', 'নুরুজ্জামান খ.'],
    ['', '?'],
]);

it('never exposes reviewer identity beyond the display name', function (): void {
    publicListing(['user_id' => $this->seller->id]);
    $review = storedReview($this->seller, 'approved', ['reviewer_id' => $this->buyer->id, 'inquiry_id' => $this->inquiry->id]);

    $content = $this->get('/sellers/'.SellerUrl::segment($this->seller))->assertOk()->getContent();

    expect($content)->toContain('Karim C.')
        ->and($content)->not->toContain('Hossain')
        ->and($content)->not->toContain($this->buyer->email)
        ->and($content)->not->toContain((string) $this->buyer->phone);

    $this->get('/sellers/'.SellerUrl::segment($this->seller))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('reviews.list.data.0.id', $review->id)
        ->missing('reviews.list.data.0.reviewer_id')
        ->missing('reviews.list.data.0.moderation_note'));
});
