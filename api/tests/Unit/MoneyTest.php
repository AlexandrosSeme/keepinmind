<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Domain\ValueObjects\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class MoneyTest extends TestCase
{
    #[Test]
    public function creates_from_cents(): void
    {
        $money = Money::fromCents(1250);

        $this->assertSame(1250, $money->cents);
        $this->assertSame('12.50', $money->toDecimalString());
    }

    #[Test]
    #[DataProvider('decimalProvider')]
    public function rounds_half_up_from_decimal(string $input, int $expectedCents): void
    {
        $this->assertSame($expectedCents, Money::fromDecimal($input)->cents);
    }

    public static function decimalProvider(): array
    {
        return [
            'exact' => ['12.50', 1250],
            'rounds down' => ['12.504', 1250],
            'rounds up at half' => ['12.505', 1251],
            'integer' => ['45', 4500],
            'one decimal' => ['10.2', 1020],
        ];
    }

    #[Test]
    public function splits_gross_into_net_and_vat(): void
    {
        // Greek VAT 24%: €45.00 gross = €36.29 net + €8.71 VAT.
        $breakdown = Money::fromCents(4500)->splitIncludingVat(24.0);

        $this->assertSame(3629, $breakdown->net->cents);
        $this->assertSame(871, $breakdown->vat->cents);
        $this->assertSame(4500, $breakdown->gross->cents);
        $this->assertSame(4500, $breakdown->net->cents + $breakdown->vat->cents);
    }

    #[Test]
    public function vat_split_always_balances(): void
    {
        foreach ([1, 999, 12345, 4500, 4550] as $cents) {
            $breakdown = Money::fromCents($cents)->splitIncludingVat(24.0);
            $this->assertSame($cents, $breakdown->net->cents + $breakdown->vat->cents);
        }
    }

    #[Test]
    public function subtract_rejects_negative_results(): void
    {
        $this->expectException(DomainRuleViolationException::class);

        Money::fromCents(100)->subtract(Money::fromCents(200));
    }

    #[Test]
    public function add_and_multiply_stay_in_cents(): void
    {
        $this->assertSame(3000, Money::fromCents(1200)->add(Money::fromCents(1800))->cents);
        $this->assertSame(2400, Money::fromCents(1200)->multiply(2)->cents);
    }
}
