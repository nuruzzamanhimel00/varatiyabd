<?php

namespace App\Services\Reviews;

use App\Models\Inquiry;
use App\Models\VisitRequest;

/**
 * Whether a user may review a seller right now and, if not, why. The reason
 * is a stable code matching `reviews.eligibility.<code>` in the language files.
 */
final readonly class ReviewEligibilityResult
{
    private function __construct(
        public bool $eligible,
        public ?string $reason,
        public Inquiry|VisitRequest|null $interaction,
    ) {}

    public static function allowed(Inquiry|VisitRequest $interaction): self
    {
        return new self(true, null, $interaction);
    }

    public static function denied(string $reason): self
    {
        return new self(false, $reason, null);
    }
}
