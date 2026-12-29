<?php

namespace App\Enums;

/**
 * The sections of the home page, in their default order. The hero always comes first.
 */
enum HomeSectionKey: string
{
    case Hero = 'hero';
    case Categories = 'categories';
    case Featured = 'featured';
    case Map = 'map';
    case Latest = 'latest';
    case Areas = 'areas';
    case How = 'how';
    case Why = 'why';
    case Owner = 'owner';
    case Faq = 'faq';

    /**
     * Sections whose button text can be changed (its destination is fixed).
     */
    public function hasButton(): bool
    {
        return in_array($this, [self::Map, self::Owner], true);
    }

    /**
     * Smallest and largest number of steps, reasons or questions; null when the section has none.
     *
     * @return array{int, int}|null
     */
    public function itemRange(): ?array
    {
        return match ($this) {
            self::How => [2, 12],
            self::Why => [2, 8],
            self::Faq => [1, 15],
            default => null,
        };
    }

    /**
     * Smallest and largest number of cards; null when the section has no such setting.
     *
     * @return array{int, int}|null
     */
    public function limitRange(): ?array
    {
        return match ($this) {
            self::Featured, self::Latest, self::Areas => [4, 12],
            default => null,
        };
    }
}
