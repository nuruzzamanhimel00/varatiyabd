<?php

namespace App\Support\Settings\Groups;

use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingGroup;

/**
 * Public contact details and taglines (SRS 34.1). Empty means "not shown".
 */
final class GeneralGroup implements SettingGroup
{
    /** Digits, spaces, `+`, `-` and brackets only (no letters or markup). */
    public const PHONE_PATTERN = '/^\+?[0-9][0-9\s\-()]{4,28}$/';

    public static function key(): string
    {
        return 'general';
    }

    public static function definitions(): array
    {
        return [
            new SettingDefinition('general', 'contact_email', 'email', null, ['email', 'max:190'], public: true),
            new SettingDefinition('general', 'phone_number', 'string', null, ['string', 'regex:'.self::PHONE_PATTERN], public: true),
            new SettingDefinition('general', 'whatsapp', 'string', null, ['string', 'regex:'.self::PHONE_PATTERN], public: true),
            new SettingDefinition('general', 'tagline_bn', 'string', null, ['string', 'max:160'], public: true),
            new SettingDefinition('general', 'tagline_en', 'string', null, ['string', 'max:160'], public: true),
        ];
    }
}
