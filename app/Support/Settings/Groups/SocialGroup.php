<?php

namespace App\Support\Settings\Groups;

use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingGroup;

/**
 * Official social profiles (SRS 34.2). Shown in the footer and on the contact
 * page only when set.
 */
final class SocialGroup implements SettingGroup
{
    /** @var list<string> */
    public const NETWORKS = ['facebook', 'youtube', 'instagram', 'x', 'linkedin'];

    public static function key(): string
    {
        return 'social';
    }

    public static function definitions(): array
    {
        return array_map(
            fn (string $network): SettingDefinition => new SettingDefinition('social', $network.'_url', 'url', null, ['url:http,https', 'max:500'], public: true),
            self::NETWORKS,
        );
    }
}
