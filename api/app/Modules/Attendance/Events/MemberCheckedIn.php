<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Events;

use App\Modules\Attendance\Models\Visit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MemberCheckedIn
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Visit $visit,
    ) {}
}
