<?php

namespace App\Notifications;

use App\Support\Locale;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Sent to every active admin when a member suggests a missing place.
 *
 * In-app only: a stream of suggestions must not become an email flood, and the
 * pending queue in the admin panel is the place to work through them. It
 * carries the place name only, never the submitter's contact details.
 */
class PlaceSuggested extends BaseAppNotification
{
    public function __construct(
        public readonly int $placeId,
        public readonly string $placeName,
    ) {
        parent::__construct();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function type(): string
    {
        return 'place.suggested';
    }

    /**
     * @return array<string, scalar|null>
     */
    protected function params(object $notifiable): array
    {
        return ['place' => $this->placeName];
    }

    protected function url(object $notifiable): ?string
    {
        return "/admin/places/{$this->placeId}/edit";
    }

    protected function mailMessage(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('places.mail.suggested.subject'))
            ->line(__('places.mail.suggested.line', ['place' => $this->placeName]))
            ->action(__('places.mail.suggested.action'), url(Locale::path("/admin/places/{$this->placeId}/edit")));
    }
}
