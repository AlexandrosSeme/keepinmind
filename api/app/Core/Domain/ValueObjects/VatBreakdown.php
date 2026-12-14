<?php

declare(strict_types=1);

namespace App\Core\Domain\ValueObjects;

/**
 * Result of splitting a gross (VAT-inclusive) amount into net and VAT parts.
 */
final readonly class VatBreakdown
{
    public function __construct(
        public Money $net,
        public Money $vat,
        public Money $gross,
    ) {}
}
