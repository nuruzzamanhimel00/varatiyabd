<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\Locale;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells a user that an admin changed their account status. One class for
 * every transition; the type is `account.<event>` (approved, rejected,
 * suspended, blocked, reactivated).
 */
class AccountStatusNotification extends BaseAppNotification
{
    /**
     * @param  string  $event  One of: approved, rejected, suspended, blocked, reactivated.
     */
    public function __construct(public string $event, public ?string $reason = null)
    {
        parent::__construct();
    }

    public function type(): string
    {
        return 'account.'.$this->event;
    }

    /**
     * @return array<string, scalar|null>
     */
    protected function params(object $notifiable): array
    {
        return ['reason' => $this->reason];
    }

    protected function url(object $notifiable): ?string
    {
        return $this->event === 'approved' || $this->event === 'reactivated' ? '/dashboard' : '/account/status';
    }

    protected function mailMessage(object $notifiable): MailMessage
    {
        /** @var User $notifiable */
        $message = (new MailMessage)
            ->subject(__('account.mail.status.'.$this->event.'.subject'))
            ->greeting(__('account.mail.greeting_name', ['name' => $notifiable->name]))
            ->line(__('account.mail.status.'.$this->event.'.line'));

        if ($this->reason !== null && $this->reason !== '') {
            $message->line(__('account.mail.status.reason', ['reason' => $this->reason]));
        }

        return $message->action(
            __('account.mail.status.action'),
            url(Locale::path((string) $this->url($notifiable), $notifiable->locale)),
        );
    }
}
