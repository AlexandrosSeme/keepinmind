<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Channels;

/**
 * Contract for SMS delivery. Production deployments bind a real provider
 * implementation (e.g. Twilio, Voip.ms) in NotificationsServiceProvider; the
 * development default logs the message.
 */
interface SmsSender
{
    public function send(string $to, string $message): void;
}
