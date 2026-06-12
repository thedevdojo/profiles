<?php

namespace Devdojo\Accounts\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

class EmailChangeVerification extends Notification
{
    use Queueable;

    public function __construct(
        public string $code,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = (int) config('devdojo.accounts.email_change.code_expires_in', 10);

        return (new MailMessage)
            ->subject(__('accounts::ui.mail.subject'))
            ->greeting(__('accounts::ui.mail.greeting'))
            ->line(__('accounts::ui.mail.line1', ['app' => config('app.name')]))
            ->line(new HtmlString(
                '<p style="font-size: 28px; font-weight: 700; letter-spacing: 6px; text-align: center; margin: 24px 0;">'
                .e($this->code).
                '</p>'
            ))
            ->line(__('accounts::ui.mail.line2', ['minutes' => $minutes]));
    }
}
