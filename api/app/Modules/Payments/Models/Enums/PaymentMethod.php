<?php

declare(strict_types=1);

namespace App\Modules\Payments\Models\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case BankTransfer = 'bank_transfer';
    case Web = 'web';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::Cash->value => 'Cash',
            self::Card->value => 'Card',
            self::BankTransfer->value => 'Bank transfer',
            self::Web->value => 'Online',
        ];
    }
}
