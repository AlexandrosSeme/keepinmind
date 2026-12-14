<?php

declare(strict_types=1);

namespace App\Modules\Classes\Models\Enums;

enum SessionStatus: string
{
    case Scheduled = 'scheduled';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::Scheduled->value => 'Scheduled',
            self::Cancelled->value => 'Cancelled',
            self::Completed->value => 'Completed',
        ];
    }
}
