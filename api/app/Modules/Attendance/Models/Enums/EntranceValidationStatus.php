<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models\Enums;

enum EntranceValidationStatus: string
{
    case Valid = 'valid';
    case Invalid = 'invalid';
    case ExpiringSoon = 'expiring_soon';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::Valid->value => 'Valid',
            self::Invalid->value => 'Invalid',
            self::ExpiringSoon->value => 'Expiring soon',
        ];
    }
}
