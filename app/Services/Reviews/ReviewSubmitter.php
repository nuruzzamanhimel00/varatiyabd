<?php

namespace App\Services\Reviews;

use App\Enums\ReviewReportReason;
use App\Enums\ReviewReportStatus;
use App\Enums\ReviewStatus;
use App\Models\Inquiry;
use App\Models\Review;
use App\Models\ReviewReport;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\ReviewNotification;
use App\Support\SellerUrl;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * Writes made by users (not moderators): a new review, a report against a
 * review and the seller's single reply. Callers have already authorised.
 */
final class ReviewSubmitter
{
    public function __construct(private readonly Reviews $reviews) {}

    /**
     * @param  array{rating: int, title: string|null, body: string}  $data
     *
     * @throws ValidationException When the interaction already backs a review.
     */
    public function submit(User $reviewer, User $seller, Inquiry|VisitRequest $interaction, array $data, string $locale): Review
    {
        $approved = ! $this->reviews->requiresApproval();

        try {
            $review = Review::query()->create([
                'reviewer_id' => $reviewer->getKey(),
                'seller_id' => $seller->getKey(),
                'property_id' => $interaction->property_id,
                'inquiry_id' => $interaction instanceof Inquiry ? $interaction->getKey() : null,
                'visit_request_id' => $interaction instanceof VisitRequest ? $interaction->getKey() : null,
                'rating' => $data['rating'],
                'title' => $data['title'],
                'body' => $data['body'],
                'locale' => $locale,
                'status' => $approved ? ReviewStatus::Approved : ReviewStatus::Pending,
                'published_at' => $approved ? now() : null,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['body' => __('reviews.eligibility.already_reviewed')]);
        }

        if ($approved) {
            $seller->notify(new ReviewNotification('received', ReviewPresenter::displayName($reviewer->name), null, '/my-reviews'));
        }

        return $review;
    }

    /**
     * @throws ValidationException When this user already reported the review.
     */
    public function report(User $reporter, Review $review, ReviewReportReason $reason, ?string $note): ReviewReport
    {
        try {
            return ReviewReport::query()->create([
                'review_id' => $review->getKey(),
                'reporter_id' => $reporter->getKey(),
                'reason' => $reason,
                'note' => $note,
                'status' => ReviewReportStatus::Open,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['reason' => __('reviews.report.duplicate')]);
        }
    }

    public function reply(Review $review, string $body): Review
    {
        $review->forceFill(['seller_reply' => $body, 'seller_replied_at' => now()])->save();

        return $review;
    }

    /**
     * Root-relative public profile URL of the seller (Bangla form; the UI localises it).
     */
    public static function profilePath(User $seller): string
    {
        return SellerUrl::url($seller, false, 'bn');
    }
}
