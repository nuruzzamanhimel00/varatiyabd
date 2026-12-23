<?php

namespace App\Support\Settings\Groups;

use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingGroup;

/**
 * Site-wide search and sharing defaults (SRS 34.3). They apply only where a
 * page supplies no description or image of its own, and are read on the
 * server, so none of them is shared with the browser.
 */
final class SeoGroup implements SettingGroup
{
    public static function key(): string
    {
        return 'seo';
    }

    public static function definitions(): array
    {
        return [
            new SettingDefinition('seo', 'meta_description_bn', 'text', null, ['string', 'max:300']),
            new SettingDefinition('seo', 'meta_description_en', 'text', null, ['string', 'max:300']),
            new SettingDefinition('seo', 'og_default_image_url', 'url', null, ['url:http,https', 'max:500']),
        ];
    }
}
