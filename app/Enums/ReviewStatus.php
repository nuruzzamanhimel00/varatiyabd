<?php

namespace App\Enums;

/**
 * Moderation state of a review (SRS 16). Only `Approved` reviews are public.
 *
 * The transition table lives here: the moderation service, policy and UI
 * flags all ask {@see self::canTransition()}.
 */
enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Hidden = 'hidden';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Hidden => 'Hidden',
        };
    }

    /**
     * The statuses a moderator may move a review to from this one.
     * Approve / reject decide a pending review, hide takes an approved one
     * off the site, restore brings a hidden review back.
     *
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Pending => [self::Approved, self::Rejected],
            self::Approved => [self::Hidden],
            self::Hidden => [self::Approved],
            self::Rejected => [],
        };
    }

    public function canTransition(self $to): bool
    {
        return in_array($to, $this->transitions(), true);
    }
}
