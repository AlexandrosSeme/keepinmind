<?php

declare(strict_types=1);

namespace App\Modules\Members\Events;

use App\Modules\Members\Models\Member;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MemberRegistered
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Member $member,
    ) {}
}
