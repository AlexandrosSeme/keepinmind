<?php

declare(strict_types=1);

namespace App\Modules\Portal\Exceptions;

use RuntimeException;

final class PortalLoginException extends RuntimeException
{
    public static function unknownPhone(): self
    {
        return new self('No member found with this phone number. Ask at reception.');
    }

    public static function blacklisted(): self
    {
        return new self('This membership is blocked. Ask at reception.');
    }

    public static function invalidEmailCredentials(): self
    {
        return new self('Invalid email or password. Ask at reception to set your password.');
    }

    public static function emailSignInDisabled(): self
    {
        return new self('Sign-in with email is currently disabled. Use your phone number.');
    }

    public static function phoneSignInDisabled(): self
    {
        return new self('Sign-in with phone number is currently disabled. Use your email and password.');
    }

    public static function otpRequired(): self
    {
        return new self('Enter the SMS code we sent to your phone to sign in.');
    }
}
