<?php

declare(strict_types=1);

namespace App\Modules\Payments\DTOs;

use App\Core\Application\DTOs\DTO;
use App\Modules\Payments\Models\Enums\PaymentMethod;
use App\Modules\Payments\Models\Enums\PaymentStatus;
use Carbon\CarbonImmutable;

final class PaymentData extends DTO
{
    public function __construct(
        public readonly int $memberId,
        public readonly int $amountCents,
        public readonly PaymentMethod $method,
        public readonly PaymentStatus $status = PaymentStatus::Completed,
        public readonly ?int $invoiceId = null,
        public readonly ?int $membershipId = null,
        public readonly ?CarbonImmutable $paidAt = null,
        public readonly ?string $reference = null,
        public readonly ?string $notes = null,
    ) {}
}
