<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base class for every application notification (SRS 14).
 *
 * Always queued, always in-app (database) + email, rendered in the
 * recipient's locale. The database payload stores translation *keys* and
 * parameters, so the UI renders it in whatever language the user reads at
 * that moment.
 */
abstract class BaseAppNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function __construct()
    {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Stable event type, e.g. `property.approved`.
     */
    abstract public function type(): string;

    /**
     * Translation parameters shared by the in-app text and the email.
     *
     * @return array<string, scalar|null>
     */
    protected function params(object $notifiable): array
    {
        return [];
    }

    /**
     * Root-relative URL the notification points to (the UI localises it).
     */
    protected function url(object $notifiable): ?string
    {
        return null;
    }

    abstract protected function mailMessage(object $notifiable): MailMessage;

    public function toMail(object $notifiable): MailMessage
    {
        return $this->mailMessage($notifiable);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type(),
            'title_key' => 'notifications.'.$this->type().'.title',
            'body_key' => 'notifications.'.$this->type().'.body',
            'params' => $this->params($notifiable),
            'url' => $this->url($notifiable),
        ];
    }
}
