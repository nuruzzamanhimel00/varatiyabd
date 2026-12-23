<?php

namespace App\Support\Settings\Groups;

use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingGroup;

/**
 * Maintenance mode (SRS 34.12). While `enabled`, everyone except signed-in
 * admins sees a 503 page with the message; see EnforceMaintenanceMode.
 * Only the on/off flag is shared with the browser (for the admin banner).
 */
final class MaintenanceGroup implements SettingGroup
{
    public static function key(): string
    {
        return 'maintenance';
    }

    public static function definitions(): array
    {
        return [
            new SettingDefinition('maintenance', 'enabled', 'bool', false, [], public: true),
            new SettingDefinition('maintenance', 'message_bn', 'text', null, ['string', 'max:1000']),
            new SettingDefinition('maintenance', 'message_en', 'text', null, ['string', 'max:1000']),
        ];
    }
}
