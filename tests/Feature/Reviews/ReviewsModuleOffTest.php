<?php

use App\Models\Review;
use App\Models\User;
use App\Services\Settings;
use App\Support\SellerUrl;
use Inertia\Testing\AssertableInertia;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/../Discovery/helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
});

it('ships switched off with moderation on', function (): void {
    $settings = app(Settings::class);

    expect($settings->bool('reviews', 'enabled'))->toBeFalse()
        ->and($settings->bool('reviews', 'require_approval'))->toBeTrue()
        ->and($settings->int('reviews', 'eligibility_days'))->toBe(90)
        ->and($settings->int('reviews', 'min_interactions'))->toBe(1);
});

it('shares only the on/off flag with the browser while off', function (): void {
    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('settings.reviews', ['enabled' => false]));
});

it('adds nothing to the seller profile while off, even when approved reviews exist', function (): void {
    $seller = reviewSeller();
    publicListing(['user_id' => $seller->id]);
    storedReview($seller);

    $response = $this->get('/sellers/'.SellerUrl::segment($seller))->assertOk();

    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('public/seller')
        ->missing('reviews')
        ->has('seo.json_ld'));

    $jsonLd = json_encode($response->viewData('page')['props']['seo']['json_ld']);

    expect($jsonLd)->not->toContain('aggregateRating')->and($jsonLd)->not->toContain('review');
});

it('answers 404 on every public review route while off', function (): void {
    $seller = reviewSeller();
    $buyer = reviewBuyer();
    reviewInquiry($buyer, $seller);
    $review = storedReview($seller);

    foreach (['', '/en'] as $prefix) {
        $this->actingAs($buyer)->post($prefix.'/sellers/'.$seller->id.'/reviews', reviewPayload())->assertNotFound();
        $this->actingAs($buyer)->post($prefix.'/reviews/'.$review->id.'/report', ['reason' => 'spam'])->assertNotFound();
        $this->actingAs($seller)->get($prefix.'/my-reviews')->assertNotFound();
        $this->actingAs($seller)->post($prefix.'/my-reviews/'.$review->id.'/reply', ['body' => 'Thanks'])->assertNotFound();
    }

    expect(Review::query()->count())->toBe(1);
});

it('keeps the admin moderation pages reachable and says the module is off', function (): void {
    $admin = User::factory()->approved()->admin()->create();
    storedReview(reviewSeller(), 'pending');

    $this->actingAs($admin)->get('/admin/reviews')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('admin/reviews/index')
        ->where('module_enabled', false)
        ->where('counts.pending', 1));

    $this->actingAs($admin)->get('/admin/reviews/reports')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('admin/reviews/reports')
        ->where('module_enabled', false));
});

it('turns everything on with the single switch', function (): void {
    $seller = reviewSeller();
    publicListing(['user_id' => $seller->id]);
    storedReview($seller);
    reviewsOn();

    $this->get('/sellers/'.SellerUrl::segment($seller))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('settings.reviews.enabled', true)
        ->where('reviews.summary.count', 1)
        ->has('reviews.list.data', 1)
        ->where('reviews.viewer.signed_in', false)
        ->where('reviews.viewer.can_review', false));
});

it('renders the same profile props with the module off as before the module existed', function (): void {
    $seller = reviewSeller();
    publicListing(['user_id' => $seller->id]);

    $this->get('/sellers/'.SellerUrl::segment($seller))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('seller')->has('listings')->has('previous')->has('seo')
        ->missing('reviews'));
});
