<?php

namespace App\Services\Reviews;

use App\Enums\ReviewReportStatus;
use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\ReviewReport;
use App\Models\User;
use App\Notifications\ReviewNotification;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moderator actions on reviews and review reports. The status transition
 * table is {@see ReviewStatus::transitions()}; every action is audited.
 */
final class ReviewModeration
{
    public function approve(Review $review, User $admin): Review
    {
        return $this->move($review, ReviewStatus::Approved, $admin, 'review.approved', null);
    }

    public function reject(Review $review, User $admin, string $reason): Review
    {
        return $this->move($review, ReviewStatus::Rejected, $admin, 'review.rejected', $reason);
    }

    public function hide(Review $review, User $admin, ?string $note = null): Review
    {
        return $this->move($review, ReviewStatus::Hidden, $admin, 'review.hidden', $note);
    }

    public function restore(Review $review, User $admin): Review
    {
        return $this->move($review, ReviewStatus::Approved, $admin, 'review.restored', null);
    }

    public function dismissReport(ReviewReport $report, User $admin, ?string $note): ReviewReport
    {
        return $this->closeReport($report, $admin, ReviewReportStatus::Dismissed, 'review_report.dismissed', $note, function (): void {});
    }

    /**
     * Take the reported review off the site and close the report.
     */
    public function hideReported(ReviewReport $report, User $admin, ?string $note): ReviewReport
    {
        return $this->closeReport($report, $admin, ReviewReportStatus::Actioned, 'review_report.hidden', $note, function () use ($report, $admin, $note): void {
            $review = $report->review;

            if ($review->status->canTransition(ReviewStatus::Hidden)) {
                $this->hide($review, $admin, $note);
            }
        });
    }

    /**
     * Warn the reviewer, leave the review as it is and close the report.
     */
    public function warnReviewer(ReviewReport $report, User $admin, ?string $note): ReviewReport
    {
        return $this->closeReport($report, $admin, ReviewReportStatus::Actioned, 'review_report.warned', $note, function () use ($report, $note): void {
            $review = $report->review->loadMissing(['reviewer', 'seller']);

            $review->reviewer->notify(new ReviewNotification(
                'warned',
                ReviewPresenter::displayName($review->seller->name),
                $note,
                ReviewSubmitter::profilePath($review->seller),
            ));
        });
    }

    private function move(Review $review, ReviewStatus $to, User $admin, string $action, ?string $note): Review
    {
        DB::transaction(function () use ($review, $to, $admin, $action, $note): void {
            $locked = Review::query()->whereKey($review->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransition($to)) {
                throw ValidationException::withMessages(['status' => __('reviews.moderation.invalid_transition')]);
            }

            $firstPublish = $to === ReviewStatus::Approved && $locked->published_at === null;

            $locked->forceFill([
                'status' => $to,
                'moderated_by' => $admin->getKey(),
                'moderated_at' => now(),
                'moderation_note' => $note,
                'published_at' => $firstPublish ? now() : $locked->published_at,
            ])->save();

            ActivityLogger::log($admin, $action, $locked, array_filter([
                'seller_id' => $locked->seller_id,
                'note' => $note,
            ], fn (mixed $value): bool => $value !== null));

            $review->setRawAttributes($locked->getAttributes(), true);

            $this->notify($locked, $to, $firstPublish, $note);
        });

        return $review;
    }

    private function notify(Review $review, ReviewStatus $to, bool $firstPublish, ?string $note): void
    {
        $review->loadMissing(['reviewer', 'seller']);
        $sellerName = ReviewPresenter::displayName($review->seller->name);

        if ($to === ReviewStatus::Rejected) {
            $review->reviewer->notify(new ReviewNotification('rejected', $sellerName, $note, ReviewSubmitter::profilePath($review->seller)));

            return;
        }

        if ($to === ReviewStatus::Approved && $firstPublish) {
            $review->reviewer->notify(new ReviewNotification('approved', $sellerName, null, ReviewSubmitter::profilePath($review->seller)));
            $review->seller->notify(new ReviewNotification('received', ReviewPresenter::displayName($review->reviewer->name), null, '/my-reviews'));
        }
    }

    /**
     * @param  callable(): void  $effect
     */
    private function closeReport(ReviewReport $report, User $admin, ReviewReportStatus $outcome, string $action, ?string $note, callable $effect): ReviewReport
    {
        DB::transaction(function () use ($report, $admin, $outcome, $action, $note, $effect): void {
            $locked = ReviewReport::query()->whereKey($report->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status->isClosed()) {
                throw ValidationException::withMessages(['status' => __('reviews.moderation.report_closed')]);
            }

            $locked->forceFill([
                'status' => $outcome,
                'handled_by' => $admin->getKey(),
                'handled_at' => now(),
                'resolution_note' => $note,
            ])->save();

            $report->setRawAttributes($locked->getAttributes(), true);

            $effect();

            ActivityLogger::log($admin, $action, $report, array_filter([
                'review_id' => $report->review_id,
                'note' => $note,
            ], fn (mixed $value): bool => $value !== null));
        });

        return $report;
    }
}
