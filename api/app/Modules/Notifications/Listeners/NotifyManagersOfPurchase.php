<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Identity\Models\Role;
use App\Modules\Memberships\Events\MembershipPurchased;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * In-app notification to managers and admins for every membership sold.
 */
class NotifyManagersOfPurchase implements ShouldQueue
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function handle(MembershipPurchased $event): void
    {
        $member = $event->membership->member?->first_name.' '.$event->membership->member?->last_name;
        $plan = $event->membership->plan?->name ?? 'membership';

        $this->notifications->notifyRoles(
            [Role::ADMIN, Role::MANAGER],
            'membership.purchased',
            'New membership sold',
            sprintf('%s purchased the %s plan (€%s). Invoice %s.', $member ?? 'A member', $plan, number_format($event->membership->price_cents / 100, 2), $event->invoice->number),
            ['membership_id' => $event->membership->id, 'invoice_id' => $event->invoice->id],
        );
    }
}
