<?php

namespace App\Enums;

enum TenantType: string
{
    case Family = 'family';
    case Bachelor = 'bachelor';
    case Any = 'any';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Family => 'Family',
            self::Bachelor => 'Bachelor',
            self::Any => 'Any',
        };
    }
}
