<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\Email\MailSender;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

/**
 * Email verification link, queued, worded in the recipient's locale and
 * pointing at the matching `/en` or root route.
 */
class AccountVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->afterCommit();
    }

    /**
     * @param  User  $notifiable
     */
    protected function verificationUrl($notifiable): string
    {
        $routeName = $notifiable->locale === config('varatiya.default_locale')
            ? 'verification.verify'
            : $notifiable->locale.'.verification.verify';

        return URL::temporarySignedRoute(
            $routeName,
            Carbon::now()->addMinutes(Config::integer('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        );
    }

    /**
     * @param  string  $url
     */
    protected function buildMailMessage($url): MailMessage
    {
        return MailSender::apply((new MailMessage)
            ->subject(__('account.mail.verify.subject'))
            ->greeting(__('account.mail.greeting'))
            ->line(__('account.mail.verify.line'))
            ->action(__('account.mail.verify.action'), $url)
            ->line(__('account.mail.verify.ignore')));
    }
}
