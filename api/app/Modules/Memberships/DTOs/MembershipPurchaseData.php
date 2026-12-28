<?php

declare(strict_types=1);

namespace App\Modules\Memberships\DTOs;

use App\Core\Application\DTOs\DTO;
use Carbon\CarbonImmutable;

final class MembershipPurchaseData extends DTO
{
    public function __construct(
        public readonly int $memberId,
        public readonly ?int $planId = null,
        public readonly ?CarbonImmutable $startsAt = null,
        public readonly ?CarbonImmutable $endsAt = null,
    ) {}
}
