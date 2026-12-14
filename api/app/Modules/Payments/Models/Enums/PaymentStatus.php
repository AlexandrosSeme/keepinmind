<?php

declare(strict_types=1);

namespace App\Modules\Payments\Models\Enums;

enum PaymentStatus: string
{
    case Completed = 'completed';
    case Pending = 'pending';
    case Failed = 'failed';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::Completed->value => 'Completed',
            self::Pending->value => 'Pending',
            self::Failed->value => 'Failed',
        ];
    }
}
