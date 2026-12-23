<?php

namespace App\Observers;

use App\Models\Review;
use App\Services\Reviews\ReviewStats;

/**
 * Keeps the cached seller rating in step with the review rows.
 */
class ReviewObserver
{
    public function __construct(private readonly ReviewStats $stats) {}

    public function saved(Review $review): void
    {
        $this->stats->forget($review->seller_id);
    }

    public function deleted(Review $review): void
    {
        $this->stats->forget($review->seller_id);
    }
}
