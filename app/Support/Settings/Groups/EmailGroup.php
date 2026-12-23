<?php

namespace App\Support\Settings\Groups;

use App\Support\Email\MailSender;
use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingGroup;

/**
 * Sender identity of outgoing email (SRS 14.4). Blank values leave the
 * `config/mail.php` defaults in force; see {@see MailSender}. The mail server
 * and its credentials are not stored here: they stay in `.env`.
 */
final class EmailGroup implements SettingGroup
{
    public static function key(): string
    {
        return 'email';
    }

    public static function definitions(): array
    {
        return [
            new SettingDefinition('email', 'from_name', 'string', null, ['max:100', 'not_regex:/[\r\n<>]/']),
            new SettingDefinition('email', 'from_address', 'email'),
            new SettingDefinition('email', 'reply_to', 'email'),
        ];
    }
}
