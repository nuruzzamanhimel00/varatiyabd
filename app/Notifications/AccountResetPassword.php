<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\Email\MailSender;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Config;

/**
 * Password reset link, queued so the request time does not reveal whether
 * the address is registered, worded in the recipient's locale.
 */
class AccountResetPassword extends ResetPassword implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $token
     */
    public function __construct($token)
    {
        parent::__construct($token);

        $this->afterCommit();
    }

    /**
     * @param  User  $notifiable
     */
    protected function resetUrl($notifiable): string
    {
        $routeName = $notifiable->locale === config('varatiya.default_locale')
            ? 'password.reset'
            : $notifiable->locale.'.password.reset';

        return route($routeName, [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }

    /**
     * @param  string  $url
     */
    protected function buildMailMessage($url): MailMessage
    {
        $broker = Config::string('auth.defaults.passwords');

        return MailSender::apply((new MailMessage)
            ->subject(__('account.mail.reset.subject'))
            ->greeting(__('account.mail.greeting'))
            ->line(__('account.mail.reset.line'))
            ->action(__('account.mail.reset.action'), $url)
            ->line(__('account.mail.reset.expires', [
                'count' => Config::integer('auth.passwords.'.$broker.'.expire'),
            ]))
            ->line(__('account.mail.reset.ignore')));
    }
}
