<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models\Enums;

enum InvoiceStatus: string
{
    case Issued = 'issued';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case Void = 'void';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::Issued->value => 'Issued',
            self::PartiallyPaid->value => 'Partially paid',
            self::Paid->value => 'Paid',
            self::Overdue->value => 'Overdue',
            self::Void->value => 'Void',
        ];
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Issued, self::PartiallyPaid, self::Overdue], true);
    }

    /**
     * @return array<int, string>
     */
    public static function openStatuses(): array
    {
        return [self::Issued->value, self::PartiallyPaid->value, self::Overdue->value];
    }
}
