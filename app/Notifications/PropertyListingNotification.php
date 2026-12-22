<?php

namespace App\Notifications;

use App\Support\Locale;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Shared behaviour of the listing lifecycle notifications sent to the owner.
 * Only scalars are stored so a queued job never depends on the model's state.
 */
abstract class PropertyListingNotification extends BaseAppNotification
{
    public function __construct(
        public readonly int $propertyId,
        public readonly string $propertyTitle,
        public readonly ?string $reason = null,
    ) {
        parent::__construct();
    }

    /**
     * Root-relative page the notification links to.
     */
    abstract protected function path(): string;

    /**
     * Translation key stem under `properties.mail.*`.
     */
    abstract protected function mailKey(): string;

    /**
     * @return array<string, scalar|null>
     */
    protected function params(object $notifiable): array
    {
        return ['title' => $this->propertyTitle, 'reason' => $this->reason];
    }

    protected function url(object $notifiable): ?string
    {
        return $this->path();
    }

    protected function mailMessage(object $notifiable): MailMessage
    {
        $key = 'properties.mail.'.$this->mailKey();
        $replace = ['title' => $this->propertyTitle, 'reason' => (string) $this->reason];

        $mail = (new MailMessage)
            ->subject(__("{$key}.subject", $replace))
            ->greeting(__('properties.mail.greeting', ['name' => $notifiable->name ?? '']))
            ->line(__("{$key}.line", $replace));

        if ($this->reason !== null && $this->reason !== '') {
            $mail->line(__('properties.mail.reason_label').' '.$this->reason);
        }

        $locale = $notifiable->locale ?? Locale::default();

        return $mail->action(__("{$key}.action"), url(Locale::path($this->path(), $locale)));
    }
}
