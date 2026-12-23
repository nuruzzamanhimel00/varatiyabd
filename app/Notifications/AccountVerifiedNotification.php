<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\Locale;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells a user that an admin gave them the "Verified by VaratiyaBD admin"
 * badge. The copy states it is an identity and contact check, not a property
 * ownership check.
 */
class AccountVerifiedNotification extends BaseAppNotification
{
    public function type(): string
    {
        return 'account.admin_verified';
    }

    protected function url(object $notifiable): ?string
    {
        return '/dashboard';
    }

    protected function mailMessage(object $notifiable): MailMessage
    {
        /** @var User $notifiable */
        return (new MailMessage)
            ->subject(__('sellers.mail.verified.subject'))
            ->greeting(__('account.mail.greeting_name', ['name' => $notifiable->name]))
            ->line(__('sellers.mail.verified.line'))
            ->line(__('sellers.explainer.admin_verified'))
            ->action(
                __('sellers.mail.verified.action'),
                url(Locale::path((string) $this->url($notifiable), $notifiable->locale)),
            );
    }
}
