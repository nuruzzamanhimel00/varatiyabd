<?php

namespace App\Enums;

enum InquiryStatus: string
{
    case New = 'new';
    case Viewed = 'viewed';
    case Contacted = 'contacted';
    case Interested = 'interested';
    case NotInterested = 'not_interested';
    case Completed = 'completed';
    case Closed = 'closed';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Viewed => 'Viewed',
            self::Contacted => 'Contacted',
            self::Interested => 'Interested',
            self::NotInterested => 'Not interested',
            self::Completed => 'Completed',
            self::Closed => 'Closed',
        };
    }

    /**
     * Whether the inquiry is still being worked on.
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::New, self::Viewed, self::Contacted, self::Interested], true);
    }
}
