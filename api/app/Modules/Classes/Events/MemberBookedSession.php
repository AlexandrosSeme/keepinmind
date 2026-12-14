<?php

declare(strict_types=1);

namespace App\Modules\Classes\Events;

use App\Modules\Classes\Models\ClassBooking;
use App\Modules\Classes\Models\ClassSession;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MemberBookedSession
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly ClassBooking $booking,
        public readonly ClassSession $session,
    ) {}
}
