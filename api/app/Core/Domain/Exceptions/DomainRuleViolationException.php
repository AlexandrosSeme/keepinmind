<?php

declare(strict_types=1);

namespace App\Core\Domain\Exceptions;

use RuntimeException;

/**
 * Raised when an operation would violate a business rule of the domain.
 * Rendered as HTTP 422 with code "domain_rule_violation" by the API layer.
 */
class DomainRuleViolationException extends RuntimeException
{
    public static function because(string $message): self
    {
        return new self($message);
    }
}
