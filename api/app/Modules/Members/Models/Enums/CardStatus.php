<?php

declare(strict_types=1);

namespace App\Modules\Members\Models\Enums;

enum CardStatus: string
{
    case Active = 'active';
    case Lost = 'lost';
    case Cancelled = 'cancelled';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::Active->value => 'Active',
            self::Lost->value => 'Lost',
            self::Cancelled->value => 'Cancelled',
        ];
    }

    public function isValidForEntry(): bool
    {
        return $this === self::Active;
    }
}
