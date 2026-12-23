<?php

namespace App\Support\Settings\Groups;

use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingGroup;

/**
 * Cookie consent banner (SRS 22.6). Everything here is shown to every visitor,
 * so every definition is `public`.
 *
 * Consent is a UX and legal gate only: the browser decides whether to load
 * non-essential scripts such as AdSense, and the server never relies on it for
 * anything security relevant. Both banner texts are optional overrides; a blank
 * one falls back to the built-in translated text.
 */
final class PrivacyGroup implements SettingGroup
{
    public static function key(): string
    {
        return 'privacy';
    }

    public static function definitions(): array
    {
        return [
            new SettingDefinition('privacy', 'consent_required', 'bool', true, public: true),
            new SettingDefinition('privacy', 'banner_text_bn', 'text', null, ['string', 'max:300'], public: true),
            new SettingDefinition('privacy', 'banner_text_en', 'text', null, ['string', 'max:300'], public: true),
            new SettingDefinition('privacy', 'policy_url', 'url', null, ['url:http,https', 'max:500'], public: true),
        ];
    }
}
