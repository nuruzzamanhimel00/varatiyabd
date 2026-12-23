<?php

namespace App\Notifications;

use App\Enums\EmailCategory;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells a reporter that moderators have finished reviewing their report.
 * The moderator's internal note is never included.
 */
class ReportResolved extends BaseAppNotification
{
    public function __construct(public readonly string $propertyTitle)
    {
        parent::__construct();
    }

    public function type(): string
    {
        return 'report.resolved';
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
        return ['property' => $this->propertyTitle];
    }

    protected function mailMessage(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('engagement.mail.report_resolved.subject'))
            ->line(__('engagement.mail.report_resolved.line', ['property' => $this->propertyTitle]));
    }
}
