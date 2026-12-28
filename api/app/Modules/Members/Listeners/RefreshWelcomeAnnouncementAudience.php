<?php

declare(strict_types=1);

namespace App\Modules\Members\Listeners;

use App\Modules\Members\Events\MemberRegistered;
use App\Modules\Notifications\Support\WelcomeAnnouncement;

/** Keeps the welcome announcement ready for each newly registered member. */
class RefreshWelcomeAnnouncementAudience
{
    public function handle(MemberRegistered $event): void
    {
        WelcomeAnnouncement::ensure();
    }
}
