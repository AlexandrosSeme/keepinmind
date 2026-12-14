<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Models\Enums;

enum MembershipStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Frozen = 'frozen';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::Pending->value => 'Pending',
            self::Active->value => 'Active',
            self::Frozen->value => 'Frozen',
            self::Expired->value => 'Expired',
            self::Cancelled->value => 'Cancelled',
        ];
    }

    public function isLive(): bool
    {
        return $this === self::Pending || $this === self::Active || $this === self::Frozen;
    }
}
