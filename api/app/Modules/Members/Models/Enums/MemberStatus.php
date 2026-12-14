<?php

declare(strict_types=1);

namespace App\Modules\Members\Models\Enums;

enum MemberStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Blacklisted = 'blacklisted';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::Active->value => 'Active',
            self::Inactive->value => 'Inactive',
            self::Blacklisted->value => 'Blacklisted',
        ];
    }
}
