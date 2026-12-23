<?php

namespace App\Services\Reviews;

use App\Services\Settings;
use App\Support\Settings\Groups\ReviewsGroup;

/**
 * The review module's switches (settings group `reviews`). Every public
 * entry point asks {@see self::enabled()} first: while it is false the module
 * does not exist for visitors.
 */
final class Reviews
{
    public function __construct(private readonly Settings $settings) {}

    public function enabled(): bool
    {
        return $this->settings->bool('reviews', 'enabled');
    }

    public function requiresApproval(): bool
    {
        return $this->settings->bool('reviews', 'require_approval');
    }

    /**
     * How many days back an interaction still lets someone review.
     */
    public function eligibilityDays(): int
    {
        return $this->settings->int('reviews', 'eligibility_days') ?? 90;
    }

    /**
     * How many recorded interactions with a seller are needed to review them.
     */
    public function minInteractions(): int
    {
        return max(1, $this->settings->int('reviews', 'min_interactions') ?? 1);
    }

    public function minTextLength(): int
    {
        return min(ReviewsGroup::TEXT_LENGTH_CEILING, max(0, $this->settings->int('reviews', 'min_text_length') ?? 20));
    }
}
