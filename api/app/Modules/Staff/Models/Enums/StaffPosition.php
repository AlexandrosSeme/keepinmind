<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models\Enums;

enum StaffPosition: string
{
    case Trainer = 'trainer';
    case Receptionist = 'receptionist';
    case Manager = 'manager';
    case Maintenance = 'maintenance';
    case Other = 'other';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::Trainer->value => 'Trainer',
            self::Receptionist->value => 'Receptionist',
            self::Manager->value => 'Manager',
            self::Maintenance->value => 'Maintenance',
            self::Other->value => 'Other',
        ];
    }
}
