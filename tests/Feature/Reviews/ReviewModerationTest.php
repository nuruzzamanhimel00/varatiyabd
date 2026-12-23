<?php

use App\Enums\ReviewReportStatus;
use App\Enums\ReviewStatus;
use App\Models\ActivityLog;
use App\Models\Review;
use App\Models\ReviewReport;
use App\Models\User;
use App\Notifications\ReviewNotification;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

require_once __DIR__.'/Helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
    $this->admin = User::factory()->approved()->admin()->create();
    $this->seller = reviewSeller();
});

it('lists reviews by status with counts, search and pagination', function (): void {
    storedReview($this->seller, 'pending', ['body' => 'Needle in a haystack review text here.']);
    storedReview($this->seller, 'pending');
    storedReview($this->seller, 'approved');
    storedReview($this->seller, 'hidden');
    Review::factory()->count(15)->pending()->create();

    $this->actingAs($this->admin)->get('/admin/reviews')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('filters.status', 'pending')
        ->where('counts', ['pending' => 17, 'approved' => 1, 'rejected' => 0, 'hidden' => 1])
        ->has('reviews.data', 15)
        ->where('reviews.last_page', 2)
        ->where('module_enabled', false));

    $this->actingAs($this->admin)->get('/admin/reviews?status=pending&q=Needle')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('reviews.data', 1));

    $this->actingAs($this->admin)->get('/admin/reviews?status=hidden')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('reviews.data', 1)
        ->where('reviews.data.0.transitions', ['approved']));

    $this->actingAs($this->admin)->get('/admin/reviews?status=nonsense')->assertSessionHasErrors('status');
});

it('approves a pending review, stamps it and notifies both sides once', function (): void {
    Notification::fake();
    $review = storedReview($this->seller, 'pending');

    $this->actingAs($this->admin)->post("/admin/reviews/{$review->id}/approve")->assertRedirect()->assertSessionHas('success');

    $review->refresh();

    expect($review->status)->toBe(ReviewStatus::Approved)
        ->and($review->published_at)->not->toBeNull()
        ->and($review->moderated_by)->toBe($this->admin->id)
        ->and($review->moderated_at)->not->toBeNull();

    Notification::assertSentTo($review->reviewer, ReviewNotification::class, fn (ReviewNotification $n): bool => $n->type() === 'review.approved');
    Notification::assertSentTo($this->seller, ReviewNotification::class, fn (ReviewNotification $n): bool => $n->type() === 'review.received');
    expect(ActivityLog::query()->where('action', 'review.approved')->where('user_id', $this->admin->id)->count())->toBe(1);
});

it('rejects with a required reason that the reviewer is told', function (): void {
    Notification::fake();
    $review = storedReview($this->seller, 'pending');

    $this->actingAs($this->admin)->post("/admin/reviews/{$review->id}/reject", [])->assertSessionHasErrors('note');
    expect($review->fresh()->status)->toBe(ReviewStatus::Pending);

    $this->actingAs($this->admin)->post("/admin/reviews/{$review->id}/reject", ['note' => 'Contains a phone number.'])->assertRedirect();

    $review->refresh();

    expect($review->status)->toBe(ReviewStatus::Rejected)->and($review->moderation_note)->toBe('Contains a phone number.');

    Notification::assertSentTo($review->reviewer, ReviewNotification::class, fn (ReviewNotification $n): bool => $n->type() === 'review.rejected' && $n->reason === 'Contains a phone number.');
    Notification::assertNotSentTo($this->seller, ReviewNotification::class);
    expect(ActivityLog::query()->where('action', 'review.rejected')->count())->toBe(1);
});

it('hides an approved review and restores it without notifying again', function (): void {
    $review = storedReview($this->seller, 'approved');
    Notification::fake();

    $this->actingAs($this->admin)->post("/admin/reviews/{$review->id}/hide", ['note' => 'Rule violation'])->assertRedirect();
    expect($review->fresh()->status)->toBe(ReviewStatus::Hidden);

    $this->actingAs($this->admin)->post("/admin/reviews/{$review->id}/restore")->assertRedirect();
    expect($review->fresh()->status)->toBe(ReviewStatus::Approved);

    Notification::assertNothingSent();
    expect(ActivityLog::query()->whereIn('action', ['review.hidden', 'review.restored'])->count())->toBe(2);
});

it('enforces the transition table', function (string $from, string $action): void {
    $review = storedReview($this->seller, $from);

    $this->actingAs($this->admin)->post("/admin/reviews/{$review->id}/{$action}", ['note' => 'x'])
        ->assertSessionHasErrors('status');

    expect($review->fresh()->status->value)->toBe($from);
})->with([
    'approve an approved review' => ['approved', 'approve'],
    'approve a rejected review' => ['rejected', 'approve'],
    'reject an approved review' => ['approved', 'reject'],
    'hide a pending review' => ['pending', 'hide'],
    'restore an approved review' => ['approved', 'restore'],
    'restore a rejected review' => ['rejected', 'restore'],
]);

it('lets the status enum describe every move', function (): void {
    expect(ReviewStatus::Pending->transitions())->toBe([ReviewStatus::Approved, ReviewStatus::Rejected])
        ->and(ReviewStatus::Approved->transitions())->toBe([ReviewStatus::Hidden])
        ->and(ReviewStatus::Hidden->transitions())->toBe([ReviewStatus::Approved])
        ->and(ReviewStatus::Rejected->transitions())->toBe([]);
});

it('handles review reports: dismiss, hide the review, or warn the reviewer', function (): void {
    Notification::fake();
    $review = storedReview($this->seller, 'approved');
    $dismiss = ReviewReport::factory()->create(['review_id' => $review->id]);
    $hide = ReviewReport::factory()->create(['review_id' => $review->id]);
    $warn = ReviewReport::factory()->create(['review_id' => $review->id]);

    $this->actingAs($this->admin)->post("/admin/reviews/reports/{$dismiss->id}/dismiss", ['note' => 'Fine'])->assertRedirect();
    expect($dismiss->fresh()->status)->toBe(ReviewReportStatus::Dismissed)->and($review->fresh()->status)->toBe(ReviewStatus::Approved);

    $this->actingAs($this->admin)->post("/admin/reviews/reports/{$warn->id}/warn", ['note' => 'Please stay polite'])->assertRedirect();
    expect($warn->fresh()->status)->toBe(ReviewReportStatus::Actioned)->and($review->fresh()->status)->toBe(ReviewStatus::Approved);
    Notification::assertSentTo($review->reviewer, ReviewNotification::class, fn (ReviewNotification $n): bool => $n->type() === 'review.warned' && $n->reason === 'Please stay polite');

    $this->actingAs($this->admin)->post("/admin/reviews/reports/{$hide->id}/hide")->assertRedirect();
    expect($hide->fresh()->status)->toBe(ReviewReportStatus::Actioned)
        ->and($hide->fresh()->handled_by)->toBe($this->admin->id)
        ->and($review->fresh()->status)->toBe(ReviewStatus::Hidden);

    expect(ActivityLog::query()->whereIn('action', ['review_report.dismissed', 'review_report.warned', 'review_report.hidden', 'review.hidden'])->count())->toBe(4);
});

it('refuses to handle a closed report twice', function (): void {
    $report = ReviewReport::factory()->create(['status' => ReviewReportStatus::Dismissed]);

    $this->actingAs($this->admin)->post("/admin/reviews/reports/{$report->id}/hide")->assertSessionHasErrors('status');

    expect($report->review->fresh()->status)->toBe(ReviewStatus::Approved);
});

it('closes a report on an already hidden review without failing', function (): void {
    $review = storedReview($this->seller, 'hidden');
    $report = ReviewReport::factory()->create(['review_id' => $review->id]);

    $this->actingAs($this->admin)->post("/admin/reviews/reports/{$report->id}/hide")->assertRedirect()->assertSessionHasNoErrors();

    expect($report->fresh()->status)->toBe(ReviewReportStatus::Actioned);
});

it('lists review reports with counts', function (): void {
    ReviewReport::factory()->count(2)->create();
    ReviewReport::factory()->create(['status' => ReviewReportStatus::Dismissed]);

    $this->actingAs($this->admin)->get('/admin/reviews/reports')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('counts', ['open' => 2, 'dismissed' => 1, 'actioned' => 0])
        ->has('reports.data', 2)
        ->has('reports.data.0.review.body'));

    $this->actingAs($this->admin)->get('/admin/reviews/reports?status=all')->assertInertia(fn (AssertableInertia $page) => $page->has('reports.data', 3));
});
