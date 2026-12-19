<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Commands;

use App\Modules\Identity\Models\Role;
use App\Modules\Memberships\Services\MembershipService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Console\Command;

class ExpireMemberships extends Command
{
    protected $signature = 'memberships:expire';

    protected $description = 'Marks due memberships as expired and notifies members and staff about expiries';

    public function handle(
        MembershipService $memberships,
        NotificationService $notifications,
        SettingsService $settings,
    ): int {
        $expired = $memberships->expireDue();
        $this->info(sprintf('Marked %d memberships as expired.', count($expired)));

        $expiring = $memberships->expiringSoon();
        $this->info(sprintf('Found %d memberships expiring soon.', $expiring->count()));

        if (! $settings->getBool('notifications.membership_expiring')) {
            return self::SUCCESS;
        }

        foreach ($expiring as $membership) {
            $notifications->sendMembershipExpiryEmail($membership);
            $notifications->sendMembershipExpirySms($membership);
        }

        if ($expiring->isNotEmpty()) {
            $notifications->notifyRoles(
                [Role::ADMIN, Role::MANAGER, Role::RECEPTIONIST],
                'membership.expiring',
                'Memberships expiring soon',
                sprintf('%d memberships expire within the configured window. Check the dashboard for the list.', $expiring->count()),
            );
        }

        return self::SUCCESS;
    }
}
