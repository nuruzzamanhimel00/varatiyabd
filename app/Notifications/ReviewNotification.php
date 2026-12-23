<?php

namespace App\Notifications;

use App\Enums\EmailCategory;
use App\Support\Locale;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Review events (SRS 16). One class for every event; the type is
 * `review.<event>`.
 *
 * `received` goes to the seller when a review becomes public; `approved`,
 * `rejected` and `warned` go to the reviewer. Only a display name (first name
 * and initial) and, for rejections, the moderator's reason are carried:
 * never the review text, an email address or a phone number.
 */
class ReviewNotification extends BaseAppNotification
{
    public const EVENTS = ['received', 'approved', 'rejected', 'warned'];

    /**
     * @param  string  $event  One of {@see self::EVENTS}.
     * @param  string  $otherName  The other party: the reviewer for `received`, the seller otherwise.
     * @param  string|null  $reason  Moderator reason, for `rejected` and `warned`.
     * @param  string|null  $path  Root-relative page the notification opens.
     */
    public function __construct(
        public string $event,
        public string $otherName,
        public ?string $reason = null,
        public ?string $path = null,
    ) {
        parent::__construct();
    }

    public function type(): string
    {
        return 'review.'.$this->event;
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
            'person' => $this->otherName,
            'reason' => $this->reason ?? '',
        ];
    }

    protected function url(object $notifiable): ?string
    {
        return $this->path;
    }

    protected function mailMessage(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__('reviews.mail.'.$this->event.'.subject'))
            ->line(__('reviews.mail.'.$this->event.'.line', ['person' => $this->otherName]));

        if ($this->reason !== null && $this->reason !== '') {
            $message->line(__('reviews.mail.reason', ['reason' => $this->reason]));
        }

        return $this->path === null
            ? $message
            : $message->action(__('reviews.mail.action'), url(Locale::path($this->path)));
    }
}
