<?php

namespace App\Support\Settings;

/**
 * A section of the admin settings. Drop a class implementing this in
 * `app/Support/Settings/Groups` and {@see SettingsRegistry} picks it up.
 */
interface SettingGroup
{
    /**
     * Unique lowercase key, also the URL segment: `/admin/settings/{group}`.
     */
    public static function key(): string;

    /**
     * @return list<SettingDefinition>
     */
    public static function definitions(): array;
}
