<?php

declare(strict_types=1);

namespace App\Modules\Members\Listeners;

use App\Modules\Members\Events\MemberRegistered;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sends the welcome email (delivery channel depends on MAIL_MAILER — the log
 * driver in development, real SMTP in production).
 */
class SendMemberWelcomeEmail implements ShouldQueue
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function handle(MemberRegistered $event): void
    {
        if ($event->member->email === null) {
            return;
        }

        $this->notifications->sendMemberWelcomeEmail($event->member);
    }
}
