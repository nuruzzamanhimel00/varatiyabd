<?php

namespace App\Enums;

enum ReviewReportStatus: string
{
    case Open = 'open';
    case Dismissed = 'dismissed';
    case Actioned = 'actioned';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Dismissed => 'Dismissed',
            self::Actioned => 'Action taken',
        };
    }

    public function isClosed(): bool
    {
        return $this !== self::Open;
    }
}
