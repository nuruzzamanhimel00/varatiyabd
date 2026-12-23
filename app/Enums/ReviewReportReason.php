<?php

namespace App\Enums;

enum ReviewReportReason: string
{
    case Spam = 'spam';
    case Offensive = 'offensive';
    case Fake = 'fake';
    case PersonalInfo = 'personal_info';
    case Other = 'other';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Spam => 'Spam or advertising',
            self::Offensive => 'Offensive language',
            self::Fake => 'Fake or not a real experience',
            self::PersonalInfo => 'Shares personal information',
            self::Other => 'Other',
        };
    }
}
