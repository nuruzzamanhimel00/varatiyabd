<?php

namespace App\Notifications;

use App\Enums\EmailCategory;
use App\Support\Locale;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Sent to the ticket owner when an admin replies. Never carries the reply text.
 */
class SupportTicketReplied extends BaseAppNotification
{
    public function __construct(
        public readonly int $ticketId,
        public readonly string $number,
        public readonly string $subject,
    ) {
        parent::__construct();
    }

    public function type(): string
    {
        return 'support.ticket_replied';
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
        return ['number' => $this->number, 'subject' => $this->subject];
    }

    protected function url(object $notifiable): ?string
    {
        return "/support/{$this->ticketId}";
    }

    protected function mailMessage(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('support.mail.ticket_replied.subject', ['number' => $this->number]))
            ->line(__('support.mail.ticket_replied.line', ['number' => $this->number, 'subject' => $this->subject]))
            ->action(__('support.mail.ticket_replied.action'), url(Locale::path("/support/{$this->ticketId}")));
    }
}
