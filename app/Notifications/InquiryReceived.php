<?php

namespace App\Notifications;

use App\Enums\EmailCategory;
use App\Support\Locale;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Sent to a listing owner when someone contacts them.
 *
 * Deliberately carries only the sender's first name and the listing title:
 * never the sender's phone, email or message.
 */
class InquiryReceived extends BaseAppNotification
{
    public function __construct(
        public readonly string $senderFirstName,
        public readonly string $propertyTitle,
    ) {
        parent::__construct();
    }

    public function type(): string
    {
        return 'inquiry.received';
    }

    public function category(): EmailCategory
    {
        return EmailCategory::Inquiries;
    }

    /**
     * @return array<string, scalar|null>
     */
    protected function params(object $notifiable): array
    {
        return [
            'sender' => $this->senderFirstName,
            'property' => $this->propertyTitle,
        ];
    }

    protected function url(object $notifiable): ?string
    {
        return '/my-inquiries?tab=received';
    }

    protected function mailMessage(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('engagement.mail.inquiry_received.subject'))
            ->line(__('engagement.mail.inquiry_received.line', [
                'sender' => $this->senderFirstName,
                'property' => $this->propertyTitle,
            ]))
            ->action(__('engagement.mail.inquiry_received.action'), url(Locale::path('/my-inquiries?tab=received')));
    }
}
