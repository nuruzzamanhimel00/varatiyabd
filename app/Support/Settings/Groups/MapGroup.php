<?php

namespace App\Support\Settings\Groups;

use App\Services\Map\MapSettings;
use App\Support\Settings\Rules\DefaultRadius;
use App\Support\Settings\Rules\RadiusList;
use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingGroup;
use Illuminate\Validation\Rule;

/**
 * Location and map settings (SRS 34.9). Read them through {@see MapSettings},
 * which parses the radius list and drops map styles that cannot be shown.
 * Provider URLs and keys are deployment configuration (`varatiya.map`), not settings.
 */
final class MapGroup implements SettingGroup
{
    public const DEFAULT_RADIUS_OPTIONS = '1, 3, 5, 10, 15, 20, 30';

    public const DEFAULT_RADIUS = 10;

    public static function key(): string
    {
        return 'map';
    }

    public static function definitions(): array
    {
        return [
            new SettingDefinition('map', 'enabled', 'bool', true, public: true),
            new SettingDefinition('map', 'gps_enabled', 'bool', true, public: true),
            new SettingDefinition('map', 'directions', 'bool', true, public: true),
            new SettingDefinition('map', 'poi', 'bool', true),
            new SettingDefinition('map', 'clustering', 'bool', true),
            new SettingDefinition('map', 'center_lat', 'string', '23.8103', ['numeric', 'between:20.3,26.8']),
            new SettingDefinition('map', 'center_lng', 'string', '90.4125', ['numeric', 'between:87.9,92.8']),
            new SettingDefinition('map', 'zoom', 'int', 11, ['integer', 'between:5,18']),
            new SettingDefinition('map', 'radius_options', 'string', self::DEFAULT_RADIUS_OPTIONS, [new RadiusList]),
            new SettingDefinition('map', 'default_radius', 'int', self::DEFAULT_RADIUS, [new DefaultRadius]),
            new SettingDefinition('map', 'default_style', 'string', 'street', [(string) Rule::in(MapSettings::STYLES)], options: MapSettings::STYLES),
            new SettingDefinition('map', 'style_light', 'bool', true),
            new SettingDefinition('map', 'style_dark', 'bool', true),
            new SettingDefinition('map', 'style_3d', 'bool', true),
            new SettingDefinition('map', 'style_standard', 'bool', true),
            new SettingDefinition('map', 'style_satellite', 'bool', true),
        ];
    }
}
