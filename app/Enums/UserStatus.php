<?php

namespace App\Enums;

enum UserStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
    case Blocked = 'blocked';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Suspended => 'Suspended',
            self::Blocked => 'Blocked',
        };
    }

    /**
     * Whether an account in this status may use the platform.
     */
    public function canAccess(): bool
    {
        return $this === self::Approved;
    }
}
