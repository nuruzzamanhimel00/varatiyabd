<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Open = 'open';
    case Reviewing = 'reviewing';
    case Resolved = 'resolved';
    case Dismissed = 'dismissed';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Reviewing => 'Reviewing',
            self::Resolved => 'Resolved',
            self::Dismissed => 'Dismissed',
        };
    }

    /**
     * Whether the report has been closed by a moderator.
     */
    public function isClosed(): bool
    {
        return in_array($this, [self::Resolved, self::Dismissed], true);
    }
}
