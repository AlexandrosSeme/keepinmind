<?php

declare(strict_types=1);

namespace App\Modules\Portal\Exceptions;

use RuntimeException;

final class PortalPinException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly int $status,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message);
    }

    public static function setupRequired(): self
    {
        return new self('Set a 4-digit PIN to sign in.', 'pin_setup_required', 409);
    }

    public static function alreadySet(): self
    {
        return new self('This membership already has a PIN. Sign in with it.', 'pin_already_set', 409);
    }

    public static function invalid(): self
    {
        return new self('Incorrect PIN. Try again or ask reception to reset it.', 'portal_pin_invalid', 401);
    }

    public static function locked(int $retryAfter): self
    {
        return new self(
            'Too many incorrect PIN attempts. Try again later or ask reception to reset it.',
            'portal_pin_locked',
            429,
            $retryAfter,
        );
    }
}
