<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Events;

use App\Modules\Memberships\Models\Membership;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MembershipCancelled
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Membership $membership,
    ) {}
}
