<?php

namespace App\Policies;

use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\User;
use App\Services\Reviews\ReviewEligibility;
use Illuminate\Auth\Access\Response;

class ReviewPolicy
{
    public function __construct(private readonly ReviewEligibility $eligibility) {}

    /**
     * Writing a review of a seller needs a recorded, recent interaction
     * (see {@see ReviewEligibility}). The refusal carries the reason.
     */
    public function create(User $user, User $seller): Response
    {
        $result = $this->eligibility->check($user, $seller);

        return $result->eligible
            ? Response::allow()
            : Response::deny(__('reviews.eligibility.'.$result->reason));
    }

    /**
     * Anyone signed in may report a public review, except its author and the
     * seller it is about.
     */
    public function report(User $user, Review $review): bool
    {
        return $review->status === ReviewStatus::Approved
            && $user->getKey() !== $review->reviewer_id
            && $user->getKey() !== $review->seller_id;
    }

    /**
     * The reviewed seller answers once, on a public review.
     */
    public function reply(User $user, Review $review): bool
    {
        return $user->getKey() === $review->seller_id
            && $review->status === ReviewStatus::Approved
            && $review->seller_reply === null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function moderate(User $user, Review $review): bool
    {
        return $user->isAdmin();
    }
}
