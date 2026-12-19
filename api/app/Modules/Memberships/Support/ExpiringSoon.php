<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Support;

use App\Modules\Settings\Services\SettingsService;

/**
 * Shared "expiring soon" window used by member status, the dashboard,
 * attendance flags and announcement audiences.
 */
final class ExpiringSoon
{
    public static function enabled(): bool
    {
        return app(SettingsService::class)->getBool('memberships.expiring_soon_enabled');
    }

    public static function days(): int
    {
        if (! self::enabled()) {
            return 0;
        }

        return max(1, app(SettingsService::class)->getInt('memberships.expiring_soon_days'));
    }

    public static function matches(?int $daysLeft): bool
    {
        return self::enabled()
            && $daysLeft !== null
            && $daysLeft >= 0
            && $daysLeft <= self::days();
    }
}
