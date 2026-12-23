<?php

namespace App\Listeners;

use App\Enums\EmailLogStatus;
use App\Models\EmailLog;
use App\Models\User;
use App\Notifications\AccountResetPassword;
use App\Notifications\AccountVerifyEmail;
use App\Notifications\BaseAppNotification;
use Illuminate\Mail\SentMessage;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Email;
use Throwable;

/**
 * Writes the email delivery log (SRS 14.5) from the notification events of the
 * mail channel.
 *
 * `NotificationSent`/`NotificationFailed` fire inside the queue worker, once
 * per delivery attempt, so they describe what really happened (a queued
 * notification that is still waiting has no row yet). The notification id is
 * stable across retries, so a retry updates the same row: failed, then sent.
 *
 * Only the subject and type are stored, never the body or any link, so
 * verification and reset tokens never reach the database. A logging failure is
 * reported but must never fail (and so re-send) the email itself.
 */
class RecordNotificationEmail
{
    public function handleSent(NotificationSent $event): void
    {
        if ($event->channel !== 'mail') {
            return;
        }

        $message = $event->response instanceof SentMessage ? $event->response->getSymfonySentMessage()->getOriginalMessage() : null;
        $subject = $message instanceof Email ? $message->getSubject() : null;

        $this->record($event->notifiable, $event->notification, EmailLogStatus::Sent, $subject, null);
    }

    public function handleFailed(NotificationFailed $event): void
    {
        if ($event->channel !== 'mail') {
            return;
        }

        $exception = $event->data['exception'] ?? null;
        $error = $exception instanceof Throwable ? $exception->getMessage() : 'Unknown error';

        $this->record($event->notifiable, $event->notification, EmailLogStatus::Failed, $this->subjectOf($event), $error);
    }

    private function record(mixed $notifiable, Notification $notification, EmailLogStatus $status, ?string $subject, ?string $error): void
    {
        try {
            $recipient = $this->recipient($notifiable);

            if ($recipient === null) {
                return;
            }

            $attributes = [
                'user_id' => $notifiable instanceof User ? $notifiable->getKey() : null,
                'recipient' => Str::limit($recipient, 190, ''),
                'type' => $this->type($notification),
                'subject' => $subject === null ? null : Str::limit($subject, 250, ''),
                'locale' => app()->getLocale(),
                'status' => $status,
                'error' => $error === null ? null : Str::limit($error, 480, ''),
                'sent_at' => $status === EmailLogStatus::Sent ? now() : null,
            ];

            if ($notification->id === null) {
                EmailLog::query()->create($attributes);

                return;
            }

            EmailLog::query()->updateOrCreate(['notification_id' => $notification->id], $attributes);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function recipient(mixed $notifiable): ?string
    {
        if ($notifiable instanceof User) {
            return $notifiable->email;
        }

        if ($notifiable instanceof AnonymousNotifiable) {
            $route = $notifiable->routeNotificationFor('mail');

            return is_string($route) ? $route : null;
        }

        return null;
    }

    /**
     * Stable type of any notification that mails: the dotted type of our own
     * classes, a fixed name for the two security mails.
     */
    private function type(Notification $notification): string
    {
        return match (true) {
            $notification instanceof BaseAppNotification => $notification->type(),
            $notification instanceof AccountVerifyEmail => 'account.verify_email',
            $notification instanceof AccountResetPassword => 'account.reset_password',
            default => Str::snake(class_basename($notification)),
        };
    }

    /**
     * The subject of the message that failed to send. Built again from the
     * notification (never stored beyond the subject); null when that fails.
     */
    private function subjectOf(NotificationFailed $event): ?string
    {
        try {
            if (! method_exists($event->notification, 'toMail')) {
                return null;
            }

            $subject = $event->notification->toMail($event->notifiable)->subject;

            return is_string($subject) ? $subject : null;
        } catch (Throwable) {
            return null;
        }
    }
}
