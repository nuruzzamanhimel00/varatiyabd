<?php

namespace App\Support\Settings\Groups;

use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingGroup;

final class GeneralGroup implements SettingGroup
{
    public static function key(): string
    {
        return 'general';
    }

    public static function definitions(): array
    {
        return [
            new SettingDefinition('general', 'contact_email', 'email', null, ['email', 'max:190'], public: true),
            new SettingDefinition('general', 'contact_phone', 'string', null, ['string', 'max:30'], public: true),
        ];
    }
}
