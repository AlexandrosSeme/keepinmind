<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Models\Enums;

enum MembershipPlanCategory: string
{
    case Subscription = 'subscription';
    case Hourly = 'hourly';
    case Kids = 'kids';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::Subscription->value => 'Subscription',
            self::Hourly->value => 'Hourly',
            self::Kids->value => 'Kids',
        ];
    }
}
