<?php

namespace App\Services\Reviews;

use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\ReviewReport;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * The review section of a public seller profile: rating summary, one page of
 * approved reviews and what the signed-in viewer may do. Only called while the
 * module is enabled.
 */
final class ReviewProfile
{
    public const PER_PAGE = 5;

    public const PAGE_NAME = 'reviews_page';

    /** Refusals worth explaining to the viewer (the others are obvious or private). */
    private const EXPLAINED = ['no_interaction', 'expired', 'not_enough', 'already_reviewed'];

    public function __construct(
        private readonly Reviews $reviews,
        private readonly ReviewStats $stats,
        private readonly ReviewEligibility $eligibility,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function props(Request $request, User $seller, ?User $viewer): array
    {
        $paginator = Review::query()
            ->approved()
            ->where('seller_id', $seller->getKey())
            ->with('reviewer:id,name')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['*'], self::PAGE_NAME)
            ->withQueryString();

        $reported = $viewer === null
            ? collect()
            : ReviewReport::query()
                ->where('reporter_id', $viewer->getKey())
                ->whereIn('review_id', $paginator->getCollection()->modelKeys())
                ->pluck('review_id');

        $paginator->through(fn (Review $review): array => ReviewPresenter::publicReview($review, $viewer, $reported->contains($review->getKey())));

        return [
            'seller_id' => $seller->getKey(),
            'summary' => $this->stats->forSeller((int) $seller->getKey()),
            'list' => $paginator,
            'viewer' => $this->viewer($seller, $viewer),
        ];
    }

    /**
     * @return array{signed_in: bool, can_review: bool, reason: string|null, message: string|null, pending: int, min_text_length: int, body_max: int}
     */
    private function viewer(User $seller, ?User $viewer): array
    {
        $base = [
            'signed_in' => $viewer !== null,
            'can_review' => false,
            'reason' => null,
            'message' => null,
            'pending' => 0,
            'min_text_length' => $this->reviews->minTextLength(),
            'body_max' => Review::BODY_MAX,
        ];

        if ($viewer === null) {
            return $base;
        }

        $result = $this->eligibility->check($viewer, $seller);
        $reason = $result->reason;

        return [
            ...$base,
            'can_review' => $result->eligible,
            'reason' => $reason,
            'message' => $reason !== null && in_array($reason, self::EXPLAINED, true) ? $this->explain($reason) : null,
            'pending' => Review::query()
                ->where('reviewer_id', $viewer->getKey())
                ->where('seller_id', $seller->getKey())
                ->where('status', ReviewStatus::Pending->value)
                ->count(),
        ];
    }

    private function explain(string $reason): string
    {
        return (string) __('reviews.eligibility.'.$reason);
    }

    /**
     * `aggregateRating` for the seller structured data, or null when there is
     * nothing to show. Built from the same approved rows the page lists.
     *
     * @return array<string, mixed>|null
     */
    public function aggregateRating(User $seller): ?array
    {
        $summary = $this->stats->forSeller((int) $seller->getKey());

        if ($summary['count'] === 0) {
            return null;
        }

        return [
            '@type' => 'AggregateRating',
            'ratingValue' => $summary['average'],
            'reviewCount' => $summary['count'],
            'bestRating' => Review::MAX_RATING,
            'worstRating' => Review::MIN_RATING,
        ];
    }
}
