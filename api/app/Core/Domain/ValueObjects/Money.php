<?php

declare(strict_types=1);

namespace App\Core\Domain\ValueObjects;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use InvalidArgumentException;

/**
 * Immutable monetary value stored as integer minor units (cents).
 *
 * All financial calculations in the application MUST go through this value
 * object to avoid floating point drift. Amounts are VAT-inclusive on the
 * public side (Greek B2C convention); VAT breakdowns are derived.
 */
final readonly class Money
{
    public function __construct(
        public int $cents,
    ) {
        if ($cents < 0) {
            throw new InvalidArgumentException('Money cannot be negative. Use subtract() with validated inputs.');
        }
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    /**
     * Accepts "12.50", 12.5, 12 — rounds half-up to the nearest cent.
     */
    public static function fromDecimal(string|float $amount): self
    {
        $scaled = bcmul((string) $amount, '100', 4);
        $rounded = self::roundHalfUp($scaled);

        return new self((int) $rounded);
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    /**
     * Clamped subtraction — never returns negative money.
     */
    public function subtract(self $other): self
    {
        if ($other->cents > $this->cents) {
            throw new DomainRuleViolationException('Subtraction would produce a negative amount.');
        }

        return new self($this->cents - $other->cents);
    }

    public function multiply(int $factor): self
    {
        return new self($this->cents * $factor);
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }

    public function isGreaterThan(self $other): bool
    {
        return $this->cents > $other->cents;
    }

    /**
     * Splits a VAT-inclusive gross amount into net + VAT parts.
     *
     * @param  float  $vatRate  Rate as percentage (e.g. 24.0 for 24%).
     */
    public function splitIncludingVat(float $vatRate): VatBreakdown
    {
        if ($vatRate < 0.0) {
            throw new InvalidArgumentException('VAT rate cannot be negative.');
        }

        $gross = (string) $this->cents;
        $net = bcdiv($gross, (string) (1 + $vatRate / 100), 2);
        $net = self::roundHalfUp($net);
        $netCents = (int) $net;
        $vatCents = $this->cents - $netCents;

        return new VatBreakdown(
            net: new self($netCents),
            vat: new self(max(0, $vatCents)),
            gross: $this,
        );
    }

    public function toDecimalString(): string
    {
        return bcdiv((string) $this->cents, '100', 2);
    }

    public function toArray(): array
    {
        return [
            'amount_cents' => $this->cents,
            'amount' => (float) $this->toDecimalString(),
        ];
    }

    private static function roundHalfUp(string $scaledValue): string
    {
        if (bccomp($scaledValue, '0', 4) >= 0) {
            return bcadd($scaledValue, '0.5', 0);
        }

        return bcsub($scaledValue, '0.5', 0);
    }
}
