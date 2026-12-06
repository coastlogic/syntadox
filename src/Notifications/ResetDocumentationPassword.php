<?php

namespace Syntadox\Docs\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetDocumentationPassword extends ResetPassword
{
    protected function resetUrl($notifiable): string
    {
        return url(route('syntadox.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
    }

    protected function buildMailMessage($url)
    {
        $expire = (int) config(
            'auth.passwords.'.config('auth.defaults.passwords').'.expire',
            60
        );

        return (new MailMessage)
            ->subject(__('syntadox::ui.password.reset_mail_subject'))
            ->line(__('syntadox::ui.password.reset_mail_intro'))
            ->action(__('syntadox::ui.password.reset_mail_action'), $url)
            ->line(__('syntadox::ui.password.reset_mail_expire', [
                'count' => $expire,
            ]))
            ->line(__('syntadox::ui.password.reset_mail_ignore'));
    }
}
