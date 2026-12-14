<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Identity\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Password-reset email shared by staff and members. The link points at the
 * matching frontend surface: members land on the portal reset screen, staff
 * on the admin reset screen.
 */
class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $token,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isMember = $notifiable instanceof User && $notifiable->isMember();
        $path = $isMember ? '/portal/reset-password' : '/reset-password';
        $email = urlencode((string) ($notifiable->email ?? ''));
        $appName = (string) config('app.name');

        $url = rtrim((string) config('app.frontend_url'), '/')
            .$path
            .'?token='.$this->token
            .'&email='.$email;

        return (new MailMessage)
            ->subject('Reset your '.$appName.' password')
            ->greeting('Hello!')
            ->line('We received a request to reset the password for your '.$appName.' account.')
            ->action('Reset password', $url)
            ->line('This link expires in 60 minutes. If you did not request it, you can safely ignore this email.');
    }
}
