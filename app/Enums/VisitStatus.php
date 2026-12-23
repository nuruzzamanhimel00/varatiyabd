<?php

namespace App\Enums;

/**
 * Lifecycle of a property visit request (SRS 12).
 *
 * The transition table lives here and nowhere else: policies, the workflow
 * service and the UI flags all ask {@see self::canTransition()}.
 */
enum VisitStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Rescheduled = 'rescheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Accepted => 'Accepted',
            self::Rejected => 'Rejected',
            self::Rescheduled => 'New time suggested',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Statuses that still need someone's attention: at most one such request
     * may exist per buyer and listing.
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Pending, self::Accepted, self::Rescheduled];
    }

    /**
     * Whether the request is still running (not rejected, completed or cancelled).
     */
    public function isActive(): bool
    {
        return in_array($this, self::active(), true);
    }

    /**
     * The statuses a party may move a request to from this one.
     *
     * Sellers answer a new request (accept, reject or suggest another time),
     * may suggest another time or decline an accepted visit, and close it as
     * completed. Buyers cancel any running request and accept a suggested time.
     *
     * @return list<self>
     */
    public function transitionsFor(VisitParty $party): array
    {
        return match ($party) {
            VisitParty::Seller => match ($this) {
                self::Pending => [self::Accepted, self::Rejected, self::Rescheduled],
                self::Accepted => [self::Rescheduled, self::Rejected, self::Completed],
                default => [],
            },
            VisitParty::Buyer => match ($this) {
                self::Pending, self::Accepted => [self::Cancelled],
                self::Rescheduled => [self::Accepted, self::Cancelled],
                default => [],
            },
        };
    }

    public function canTransition(VisitParty $party, self $to): bool
    {
        return in_array($to, $this->transitionsFor($party), true);
    }
}
