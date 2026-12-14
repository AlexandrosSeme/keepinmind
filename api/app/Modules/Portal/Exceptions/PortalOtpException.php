<?php

declare(strict_types=1);

namespace App\Modules\Portal\Exceptions;

use RuntimeException;

/**
 * OTP failures carry a machine-readable code so the portal can show the
 * right next step (retry, wait, call reception) instead of a generic error.
 */
final class PortalOtpException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly int $status = 422,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message);
    }

    public static function unknownPhone(): self
    {
        return new self(
            'This phone number is not registered. Ask at reception to add it to your membership.',
            'portal_phone_unknown',
        );
    }

    public static function blacklisted(): self
    {
        return new self('This membership is blocked. Ask at reception.', 'portal_member_blocked');
    }

    public static function inactive(): self
    {
        return new self('This membership is inactive. Ask at reception.', 'portal_member_inactive');
    }

    public static function throttled(int $seconds): self
    {
        return new self(
            sprintf('Please wait %d seconds before requesting another code.', $seconds),
            'portal_otp_throttled',
            429,
            $seconds,
        );
    }

    public static function smsUnavailable(): self
    {
        return new self(
            'SMS sign-in is not configured. Ask at reception to set a password for your account.',
            'portal_sms_unavailable',
            503,
        );
    }

    public static function smsFailed(): self
    {
        return new self(
            'The code could not be sent right now. Try again in a moment.',
            'portal_sms_failed',
            502,
        );
    }

    public static function invalidCode(): self
    {
        return new self('The code is invalid or has expired.', 'portal_otp_invalid');
    }

    public static function tooManyAttempts(): self
    {
        return new self(
            'Too many incorrect attempts. Request a new code.',
            'portal_otp_attempts_exceeded',
        );
    }
}
