<?php

namespace App\Support\Email;

use App\Services\Settings;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Applies the admin-chosen sender identity (SRS 14.4) to an outgoing message.
 * Blank settings leave the `config/mail.php` defaults in force. The SMTP
 * connection itself stays in `.env`.
 */
final class MailSender
{
    public static function apply(MailMessage $mail): MailMessage
    {
        $settings = app(Settings::class);

        $address = $settings->string('email', 'from_address');
        $name = $settings->string('email', 'from_name');
        $replyTo = $settings->string('email', 'reply_to');

        if ($address !== null || $name !== null) {
            $mail->from(
                $address ?? config('mail.from.address'),
                $name ?? config('mail.from.name'),
            );
        }

        if ($replyTo !== null) {
            $mail->replyTo($replyTo);
        }

        return $mail;
    }
}
