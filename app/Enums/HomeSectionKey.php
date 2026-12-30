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
    case Story = 'story';
    case Stats = 'stats';
    case Map = 'map';
    case Budget = 'budget';
    case Latest = 'latest';
    case Areas = 'areas';
    case How = 'how';
    case Approval = 'approval';
    case Why = 'why';
    case Visit = 'visit';
    case Owner = 'owner';
    case Faq = 'faq';

    /**
     * Sections whose button text can be changed (its destination is fixed).
     */
    public function hasButton(): bool
    {
        return in_array($this, [self::Story, self::Map, self::Budget, self::Visit, self::Owner], true);
    }

    /**
     * Sections with a drawn sign or stamp whose words can be changed.
     */
    public function hasSign(): bool
    {
        return in_array($this, [self::Hero, self::Approval, self::Visit, self::Owner], true);
    }

    /**
     * Other public pages the section is on until an admin chooses; null when it stays on the home page.
     *
     * @return list<string>|null
     */
    public function defaultPlaces(): ?array
    {
        return match ($this) {
            self::Story, self::Stats => ['about'],
            self::Approval => ['how-it-works'],
            self::Visit => ['safety', 'listing'],
            self::Budget => [],
            default => null,
        };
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
            self::Approval => [3, 5],
            self::Why => [2, 8],
            self::Visit => [4, 7],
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
