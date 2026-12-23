<?php

namespace App\Notifications;

use App\Enums\EmailCategory;
use App\Enums\TicketStatus;
use App\Support\Locale;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Sent to the ticket owner when an admin resolves or closes the ticket.
 * The type depends on the new status (`support.ticket_resolved` / `support.ticket_closed`).
 */
class SupportTicketStatusChanged extends BaseAppNotification
{
    public function __construct(
        public readonly int $ticketId,
        public readonly string $number,
        public readonly string $subject,
        public readonly string $status,
    ) {
        parent::__construct();
    }

    public function type(): string
    {
        return $this->status === TicketStatus::Closed->value
            ? 'support.ticket_closed'
            : 'support.ticket_resolved';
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
        $key = $this->status === TicketStatus::Closed->value ? 'ticket_closed' : 'ticket_resolved';

        return (new MailMessage)
            ->subject(__("support.mail.{$key}.subject", ['number' => $this->number]))
            ->line(__("support.mail.{$key}.line", ['number' => $this->number, 'subject' => $this->subject]))
            ->action(__("support.mail.{$key}.action"), url(Locale::path("/support/{$this->ticketId}")));
    }
}
