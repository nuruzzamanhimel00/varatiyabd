<?php

namespace App\Notifications;

use App\Enums\EmailCategory;
use App\Services\EmailPreferences;
use App\Support\Email\EmailTemplateRenderer;
use App\Support\Email\MailSender;
use App\Support\Locale;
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
 *
 * Email (SRS 14.2-14.6): each class declares an {@see EmailCategory}; the mail
 * channel is dropped when the recipient switched that optional category off
 * (the in-app copy is unaffected). The default category is mandatory, so a
 * class that forgets to declare one never silently stops sending. The wording
 * can be overridden by an admin template and falls back to `lang/`; the sender
 * identity comes from the `email` settings group.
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
        return $this->mailAllowed($notifiable) ? ['database', 'mail'] : ['database'];
    }

    /**
     * Which email preference gates this notification. Mandatory (account,
     * security) unless a subclass declares an optional category.
     */
    public function category(): EmailCategory
    {
        return EmailCategory::Mandatory;
    }

    /**
     * Whether the recipient's email preferences let this notification be mailed.
     */
    protected function mailAllowed(object $notifiable): bool
    {
        return app(EmailPreferences::class)->allows($notifiable, $this->category());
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

    /**
     * The message as built from the translation files, before any admin template.
     */
    public function defaultMail(object $notifiable): MailMessage
    {
        return $this->mailMessage($notifiable);
    }

    /**
     * Values an email template may use as `{placeholders}`: the shared ones
     * (`name`, `site_name`, `url`) plus this notification's {@see self::params()}.
     * The shared ones win on a clash.
     *
     * @return array<string, string>
     */
    public function templateValues(object $notifiable, ?MailMessage $mail = null): array
    {
        $values = [];

        foreach ($this->params($notifiable) as $key => $value) {
            $values[$key] = (string) $value;
        }

        return [
            ...$values,
            'name' => (string) ($notifiable->name ?? ''),
            'site_name' => (string) config('app.name'),
            'url' => (string) ($mail->actionUrl ?? ''),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = $this->mailMessage($notifiable);
        $mail = app(EmailTemplateRenderer::class)->apply(
            $this->type(),
            $mail,
            $this->templateValues($notifiable, $mail),
            Locale::current(),
        );

        return MailSender::apply($mail);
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
