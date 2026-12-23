<?php

namespace App\Support\Settings\Groups;

use App\Services\Ads;
use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingGroup;

/**
 * Google AdSense configuration (SRS 22 and 34.13).
 *
 * Nothing here is secret: a publisher id and ad slot ids are printed in the page
 * source of every site that shows ads. The browser receives them through the
 * lazily built `ads` Inertia prop ({@see Ads}), so none of these
 * definitions is `public` (they would otherwise be repeated in `settings`).
 *
 * Every placement has the same trio: `<placement>_enabled`, `<placement>_slot`
 * and `<placement>_device`.
 */
final class AdsGroup implements SettingGroup
{
    /** @var list<string> Placement keys (SRS 22.3). */
    public const PLACEMENTS = [
        'home_after_hero',
        'home_after_categories',
        'home_between_listings',
        'listing_in_results',
        'listing_sidebar',
        'details_after_description',
        'details_sidebar',
        'details_before_similar',
        'article_middle',
        'article_end',
    ];

    /** @var list<string> */
    public const DEVICES = ['all', 'desktop', 'mobile'];

    public const PUBLISHER_ID_PATTERN = '/^ca-pub-\d{10,20}$/';

    public const SLOT_PATTERN = '/^\d{5,20}$/';

    public static function key(): string
    {
        return 'ads';
    }

    public static function definitions(): array
    {
        $definitions = [
            new SettingDefinition('ads', 'enabled', 'bool', false),
            new SettingDefinition('ads', 'publisher_id', 'string', null, ['string', 'regex:'.self::PUBLISHER_ID_PATTERN]),
        ];

        foreach (self::PLACEMENTS as $placement) {
            $definitions[] = new SettingDefinition('ads', "{$placement}_enabled", 'bool', true);
            $definitions[] = new SettingDefinition('ads', "{$placement}_slot", 'string', null, ['string', 'regex:'.self::SLOT_PATTERN]);
            $definitions[] = new SettingDefinition('ads', "{$placement}_device", 'string', 'all', ['string', 'in:'.implode(',', self::DEVICES)]);
        }

        return $definitions;
    }
}
