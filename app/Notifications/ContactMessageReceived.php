<?php

namespace App\Notifications;

use App\Enums\EmailCategory;
use App\Support\Locale;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Sent to every active admin when someone uses the Contact Us form.
 *
 * In-app only unless `support.contact.notify_by_mail` is on, so a spammer
 * cannot turn the form into an email flood. Carries the subject only, never
 * the sender's address or the message text.
 */
class ContactMessageReceived extends BaseAppNotification
{
    public function __construct(
        public readonly int $messageId,
        public readonly string $subject,
    ) {
        parent::__construct();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = parent::via($notifiable);

        return config('support.contact.notify_by_mail') ? $channels : ['database'];
    }

    public function type(): string
    {
        return 'support.contact_received';
    }

    public function category(): EmailCategory
    {
        return EmailCategory::Support;
    }

    /**
     * @return array<string, scalar|null>
     */
    protected function params(object $notifiable): array
    {
        return ['subject' => $this->subject];
    }

    protected function url(object $notifiable): ?string
    {
        return "/admin/contact-messages/{$this->messageId}";
    }

    protected function mailMessage(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('support.mail.contact_received.subject'))
            ->line(__('support.mail.contact_received.line', ['subject' => $this->subject]))
            ->action(__('support.mail.contact_received.action'), url(Locale::path("/admin/contact-messages/{$this->messageId}")));
    }
}
