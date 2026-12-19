<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Invite / password reset link. Sent immediately (not queued) so a new user is never left waiting.
 */
class SetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);
        $minutes = config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('[e-APAR] Set your password')
            ->greeting('Dear '.$notifiable->name.',')
            ->line('An account has been created for you on the ICCR e-APAR portal, or a password reset was requested.')
            ->line('Your login ID is your employee code: '.$notifiable->employee_code)
            ->action('Set password', $url)
            ->line("This link expires in {$minutes} minutes. If you did not expect this email, contact the Administration Section.");
    }
}
