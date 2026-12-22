<?php

namespace App\Enums;

enum Furnishing: string
{
    case Furnished = 'furnished';
    case SemiFurnished = 'semi_furnished';
    case Unfurnished = 'unfurnished';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Furnished => 'Furnished',
            self::SemiFurnished => 'Semi-furnished',
            self::Unfurnished => 'Unfurnished',
        };
    }
}
