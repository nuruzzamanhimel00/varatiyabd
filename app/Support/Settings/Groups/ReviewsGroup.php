<?php

namespace App\Support\Settings\Groups;

use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingGroup;

/**
 * Reviews and ratings (SRS 16). The module is built but ships switched off:
 * while `enabled` is false no review UI, route or structured data exists on
 * the public site. `enabled` is public so the browser can hide review UI;
 * the rest is read on the server only.
 */
final class ReviewsGroup implements SettingGroup
{
    public const WINDOW_MIN_DAYS = 7;

    public const WINDOW_MAX_DAYS = 365;

    public const TEXT_LENGTH_CEILING = 500;

    public static function key(): string
    {
        return 'reviews';
    }

    public static function definitions(): array
    {
        return [
            new SettingDefinition('reviews', 'enabled', 'bool', false, public: true),
            new SettingDefinition('reviews', 'require_approval', 'bool', true),
            new SettingDefinition('reviews', 'eligibility_days', 'int', 90, ['integer', 'between:'.self::WINDOW_MIN_DAYS.','.self::WINDOW_MAX_DAYS]),
            new SettingDefinition('reviews', 'min_interactions', 'int', 1, ['integer', 'between:1,10']),
            new SettingDefinition('reviews', 'min_text_length', 'int', 20, ['integer', 'between:0,'.self::TEXT_LENGTH_CEILING]),
        ];
    }
}
