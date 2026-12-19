<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** One-time login code. Sent immediately (not queued). */
class LoginOtpNotification extends Notification
{
    public function __construct(public string $code, public int $minutes) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('[e-APAR] Your login code')
            ->greeting('Dear '.$notifiable->name.',')
            ->line('Your one-time login code is:')
            ->line('**'.$this->code.'**')
            ->line("It is valid for {$this->minutes} minutes and can be used once.")
            ->line('If you did not try to log in, change your password and inform the Administration Section.');
    }
}
