<?php

use App\Models\ReviewReport;
use App\Models\User;
use App\Services\Settings;
use Inertia\Testing\AssertableInertia;

require_once __DIR__.'/Helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
    $this->seller = reviewSeller();
    $this->review = storedReview($this->seller, 'pending');
    $this->report = ReviewReport::factory()->create();
    $this->admin = User::factory()->approved()->admin()->create();
    $this->buyer = reviewBuyer(['name' => 'Plain Buyer']);
});

/**
 * Every admin review route, with the module both off and on.
 *
 * @return array<string, array{0: string, 1: string}>
 */
dataset('admin review routes', fn (): array => [
    'queue' => ['GET', '/admin/reviews'],
    'reports' => ['GET', '/admin/reviews/reports'],
    'approve' => ['POST', '/admin/reviews/1/approve'],
    'reject' => ['POST', '/admin/reviews/1/reject'],
    'hide' => ['POST', '/admin/reviews/1/hide'],
    'restore' => ['POST', '/admin/reviews/1/restore'],
    'dismiss report' => ['POST', '/admin/reviews/reports/1/dismiss'],
    'hide report' => ['POST', '/admin/reviews/reports/1/hide'],
    'warn report' => ['POST', '/admin/reviews/reports/1/warn'],
]);

it('keeps admin review routes away from guests, buyers and sellers', function (string $method, string $url, bool $on): void {
    if ($on) {
        reviewsOn();
    }

    foreach (['', '/en'] as $prefix) {
        $this->call($method, $prefix.$url)->assertRedirect($prefix.'/admin/login');
    }

    foreach (['', '/en'] as $prefix) {
        $this->actingAs($this->buyer)->call($method, $prefix.$url)->assertForbidden();
        $this->actingAs($this->seller)->call($method, $prefix.$url)->assertForbidden();
    }
})->with('admin review routes')->with([false, true]);

it('lets an admin through to both pages', function (): void {
    $this->actingAs($this->admin)->get('/admin/reviews')->assertOk();
    $this->actingAs($this->admin)->get('/en/admin/reviews/reports')->assertOk();
});

it('keeps seller review routes away from guests and non-sellers', function (): void {
    reviewsOn();

    $this->get('/my-reviews')->assertRedirect('/login');
    $this->post("/my-reviews/{$this->review->id}/reply", ['body' => 'Hi'])->assertRedirect('/login');

    foreach ([$this->buyer, $this->admin] as $user) {
        $this->actingAs($user)->get('/my-reviews')->assertForbidden();
        $this->actingAs($user)->post("/my-reviews/{$this->review->id}/reply", ['body' => 'Hi'])->assertForbidden();
    }
});

it('keeps public write routes away from guests', function (): void {
    reviewsOn();

    $this->post(reviewUrl($this->seller), reviewPayload())->assertRedirect('/login');
    $this->post("/reviews/{$this->review->id}/report", ['reason' => 'spam'])->assertRedirect('/login');
});

it('does not let moderation reach reviews through another role', function (): void {
    foreach (['approve', 'reject', 'hide', 'restore'] as $action) {
        $this->actingAs($this->seller)->post("/admin/reviews/{$this->review->id}/{$action}", ['note' => 'x'])->assertForbidden();
    }

    expect($this->review->fresh()->status->value)->toBe('pending');
});

describe('settings', function (): void {
    it('shows the reviews group in the admin settings', function (): void {
        $this->actingAs($this->admin)->get('/admin/settings/reviews')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('group', 'reviews')
            ->has('fields', 5));
    });

    it('validates the limits', function (string $key, mixed $value): void {
        $this->actingAs($this->admin)->put('/admin/settings/reviews', ['values' => [$key => $value]])->assertSessionHasErrors($key);
    })->with([
        'window too short' => ['eligibility_days', 3],
        'window too long' => ['eligibility_days', 1000],
        'zero interactions' => ['min_interactions', 0],
        'text length too big' => ['min_text_length', 5000],
        'enabled not boolean' => ['enabled', 'maybe'],
    ]);

    it('switches the module on and off from the settings page', function (): void {
        $this->actingAs($this->admin)->put('/admin/settings/reviews', ['values' => ['enabled' => true]])->assertSessionHasNoErrors();
        expect(app(Settings::class)->bool('reviews', 'enabled'))->toBeTrue();

        $this->actingAs($this->admin)->put('/admin/settings/reviews', ['values' => ['enabled' => false]])->assertSessionHasNoErrors();
        expect(app(Settings::class)->bool('reviews', 'enabled'))->toBeFalse();
    });
});
