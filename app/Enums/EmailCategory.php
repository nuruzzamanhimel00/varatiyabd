<?php

namespace App\Enums;

/**
 * What an email is about, which decides whether the recipient may switch it
 * off (SRS 14.6). `Mandatory` (account, security, verification) is always sent.
 */
enum EmailCategory: string
{
    case Mandatory = 'mandatory';
    case Inquiries = 'inquiries';
    case Visits = 'visits';
    case PropertyUpdates = 'property_updates';
    case SavedSearches = 'saved_searches';
    case Support = 'support';
    case News = 'news';

    /**
     * Whether a user can opt out of this category.
     */
    public function isOptional(): bool
    {
        return $this !== self::Mandatory;
    }

    /**
     * The categories a user can switch on or off, in display order.
     *
     * @return list<self>
     */
    public static function optional(): array
    {
        return array_values(array_filter(self::cases(), fn (self $case): bool => $case->isOptional()));
    }
}
