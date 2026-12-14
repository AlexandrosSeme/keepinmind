<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Identity\Models\Role;
use App\Modules\Memberships\Events\MembershipExpired;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * In-app notification to managers and admins so staff can follow up for renewal.
 */
class NotifyStaffOfExpiry implements ShouldQueue
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function handle(MembershipExpired $event): void
    {
        $member = $event->membership->member;

        $this->notifications->notifyRoles(
            [Role::ADMIN, Role::MANAGER, Role::RECEPTIONIST],
            'membership.expired',
            'Membership expired',
            sprintf(
                'The %s membership of %s expired on %s.',
                $event->membership->plan?->name ?? 'membership',
                $member?->first_name.' '.$member?->last_name ?? 'a member',
                $event->membership->ends_at->toDateString(),
            ),
            ['membership_id' => $event->membership->id],
        );
    }
}
