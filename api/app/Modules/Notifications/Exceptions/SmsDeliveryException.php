<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Exceptions;

use RuntimeException;

final class SmsDeliveryException extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self('The http SMS driver is selected but SMS_HTTP_ENDPOINT is not configured.');
    }

    public static function gatewayFailed(string $reason): self
    {
        return new self("The SMS gateway rejected the request: {$reason}");
    }
}
