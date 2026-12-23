<?php

namespace App\Services\Reviews;

use App\Enums\VisitStatus;
use App\Models\Inquiry;
use App\Models\Review;
use App\Models\User;
use App\Models\VisitRequest;
use App\Services\SellerProfile;
use DateTimeInterface;
use Illuminate\Support\Collection;

/**
 * Who may review whom (SRS 16: only users with an eligible, recorded
 * interaction). Qualifying interactions with the seller are an inquiry the
 * user sent or a visit request the seller accepted or completed, recent enough
 * for the configured window. Each interaction can back one review.
 */
final class ReviewEligibility
{
    public function __construct(
        private readonly Reviews $reviews,
        private readonly SellerProfile $profiles,
    ) {}

    public function check(User $reviewer, User $seller): ReviewEligibilityResult
    {
        if ($reviewer->getKey() === $seller->getKey()) {
            return ReviewEligibilityResult::denied('self');
        }

        if (! $reviewer->isApproved()) {
            return ReviewEligibilityResult::denied('inactive');
        }

        if ($this->profiles->findPublic((int) $seller->getKey()) === null) {
            return ReviewEligibilityResult::denied('unavailable');
        }

        $cutoff = now()->subDays($this->reviews->eligibilityDays());

        $all = $this->interactions($reviewer, $seller, null);

        if ($all->isEmpty()) {
            return ReviewEligibilityResult::denied('no_interaction');
        }

        $recent = $this->interactions($reviewer, $seller, $cutoff);

        if ($recent->isEmpty()) {
            return ReviewEligibilityResult::denied('expired');
        }

        if ($recent->count() < $this->reviews->minInteractions()) {
            return ReviewEligibilityResult::denied('not_enough');
        }

        $reviewedInquiries = Review::query()
            ->where('reviewer_id', $reviewer->getKey())
            ->whereNotNull('inquiry_id')
            ->pluck('inquiry_id');

        $reviewedVisits = Review::query()
            ->where('reviewer_id', $reviewer->getKey())
            ->whereNotNull('visit_request_id')
            ->pluck('visit_request_id');

        $open = $recent->first(fn (Inquiry|VisitRequest $interaction): bool => $interaction instanceof Inquiry
            ? ! $reviewedInquiries->contains($interaction->getKey())
            : ! $reviewedVisits->contains($interaction->getKey()));

        return $open === null
            ? ReviewEligibilityResult::denied('already_reviewed')
            : ReviewEligibilityResult::allowed($open);
    }

    /**
     * Qualifying interactions between the two users, newest first.
     *
     * @return Collection<int, Inquiry|VisitRequest>
     */
    private function interactions(User $reviewer, User $seller, ?DateTimeInterface $since): Collection
    {
        $inquiries = Inquiry::query()
            ->where('buyer_id', $reviewer->getKey())
            ->where('seller_id', $seller->getKey())
            ->when($since !== null, fn ($query) => $query->where('created_at', '>=', $since))
            ->get();

        $visits = VisitRequest::query()
            ->where('buyer_id', $reviewer->getKey())
            ->where('seller_id', $seller->getKey())
            ->whereIn('status', [VisitStatus::Accepted->value, VisitStatus::Completed->value])
            ->when($since !== null, fn ($query) => $query->whereRaw('COALESCE(completed_at, responded_at, created_at) >= ?', [$since]))
            ->get();

        /** @var Collection<int, Inquiry|VisitRequest> $merged */
        $merged = $inquiries->toBase()->merge($visits->toBase());

        return $merged
            ->sortByDesc(fn (Inquiry|VisitRequest $interaction): int => (int) $interaction->created_at?->getTimestamp())
            ->values();
    }
}
