<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Channels;

use Illuminate\Support\Facades\Log;

/**
 * Development SMS driver: writes messages to the application log so the
 * sending path is exercised end-to-end without a paid provider. Swap via
 * SMS_DRIVER in production (see NotificationsServiceProvider).
 */
class LogSmsSender implements SmsSender
{
    public function send(string $to, string $message): void
    {
        Log::channel('stack')->info('[SMS] Would send SMS', [
            'to' => $to,
            'message' => $message,
        ]);
    }
}
