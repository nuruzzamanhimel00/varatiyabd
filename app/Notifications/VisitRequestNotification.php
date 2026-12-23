<?php

namespace App\Notifications;

use App\Enums\EmailCategory;
use App\Support\Locale;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells one side of a visit request about a change made by the other.
 * One class for every event; the type is `visit.<event>`.
 *
 * Deliberately carries only a first name, the listing title and the agreed
 * date and time: never a phone number, email or free-text message.
 */
class VisitRequestNotification extends BaseAppNotification
{
    /**
     * Events sent to the listing owner (they open the "received" tab).
     */
    public const SELLER_EVENTS = ['requested', 'cancelled', 'reschedule_accepted'];

    /**
     * Events sent to the buyer (they open the "sent" tab).
     */
    public const BUYER_EVENTS = ['accepted', 'rejected', 'rescheduled', 'completed'];

    /**
     * @param  string  $event  One of {@see self::SELLER_EVENTS} or {@see self::BUYER_EVENTS}.
     * @param  string  $actorFirstName  Who caused the event.
     * @param  string|null  $date  `Y-m-d` of the visit this event is about.
     * @param  string|null  $time  `H:i` of the visit this event is about.
     */
    public function __construct(
        public string $event,
        public string $actorFirstName,
        public string $propertyTitle,
        public ?string $date = null,
        public ?string $time = null,
    ) {
        parent::__construct();
    }

    public function type(): string
    {
        return 'visit.'.$this->event;
    }

    public function category(): EmailCategory
    {
        return EmailCategory::Visits;
    }

    /**
     * @return array<string, scalar|null>
     */
    protected function params(object $notifiable): array
    {
        return [
            'actor' => $this->actorFirstName,
            'property' => $this->propertyTitle,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function templateValues(object $notifiable, ?MailMessage $mail = null): array
    {
        return [
            ...parent::templateValues($notifiable, $mail),
            'date' => Locale::digits((string) $this->date),
            'time' => Locale::digits((string) $this->time),
        ];
    }

    protected function url(object $notifiable): ?string
    {
        return in_array($this->event, self::SELLER_EVENTS, true)
            ? '/my-visits?tab=received'
            : '/my-visits?tab=sent';
    }

    protected function mailMessage(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__('visits.mail.'.$this->event.'.subject'))
            ->line(__('visits.mail.'.$this->event.'.line', [
                'actor' => $this->actorFirstName,
                'property' => $this->propertyTitle,
            ]));

        if ($this->date !== null && $this->time !== null) {
            $message->line(__('visits.mail.when', [
                'date' => Locale::digits($this->date),
                'time' => Locale::digits($this->time),
            ]));
        }

        return $message
            ->line(__('visits.mail.disclaimer'))
            ->action(__('visits.mail.action'), url(Locale::path((string) $this->url($notifiable))));
    }
}
