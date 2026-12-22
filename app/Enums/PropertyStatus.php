<?php

namespace App\Enums;

enum PropertyStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case ChangesRequested = 'changes_requested';
    case Rented = 'rented';
    case Unavailable = 'unavailable';
    case Expired = 'expired';
    case Archived = 'archived';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Pending => 'Pending review',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::ChangesRequested => 'Changes requested',
            self::Rented => 'Rented',
            self::Unavailable => 'Unavailable',
            self::Expired => 'Expired',
            self::Archived => 'Archived',
        };
    }

    /**
     * Statuses this status may move to.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Pending, self::Archived],
            self::Pending => [self::Approved, self::Rejected, self::ChangesRequested, self::Draft, self::Archived],
            self::ChangesRequested, self::Rejected => [self::Pending, self::Draft, self::Archived],
            self::Approved => [self::Rented, self::Unavailable, self::Expired, self::Pending, self::Archived],
            self::Rented, self::Unavailable => [self::Approved, self::Archived],
            self::Expired => [self::Pending, self::Archived],
            self::Archived => [self::Draft],
        };
    }

    /**
     * Whether a property may move from this status to the given one.
     */
    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /**
     * Only approved listings are shown to the public.
     */
    public function isPubliclyVisible(): bool
    {
        return $this === self::Approved;
    }

    /**
     * Whether the owner may still edit the listing freely.
     */
    public function isEditableByOwner(): bool
    {
        return in_array($this, [self::Draft, self::Rejected, self::ChangesRequested], true);
    }
}
