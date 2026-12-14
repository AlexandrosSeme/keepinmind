<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Channels;

use App\Modules\Notifications\Channels\HttpSmsSender;
use App\Modules\Notifications\Channels\LogSmsSender;
use InvalidArgumentException;

/**
 * Maps the configured SMS_DRIVER to its SmsSender implementation. Kept as an
 * isolated factory so the mapping (and its failure mode for unknown drivers)
 * can be unit-tested without booting the application.
 */
final class SmsDriverFactory
{
    /** @var array<string, class-string<SmsSender>> */
    public const DRIVERS = [
        'log' => LogSmsSender::class,
        'http' => HttpSmsSender::class,
    ];

    /**
     * @return class-string<SmsSender>
     */
    public static function className(string $driver): string
    {
        return self::DRIVERS[$driver]
            ?? throw new InvalidArgumentException(
                "Unknown SMS_DRIVER [{$driver}]. Supported drivers: " . implode(', ', array_keys(self::DRIVERS)) . '.',
            );
    }
}
