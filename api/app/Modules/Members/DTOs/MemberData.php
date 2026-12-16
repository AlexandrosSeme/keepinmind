<?php

declare(strict_types=1);

namespace App\Modules\Members\DTOs;

use App\Core\Application\DTOs\DTO;
use App\Modules\Members\Models\Enums\CardStatus;
use App\Modules\Members\Models\Enums\MemberStatus;
use Carbon\CarbonImmutable;

final class MemberData extends DTO
{
    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly ?string $email = null,
        public readonly ?string $phone = null,
        public readonly ?string $homePhone = null,
        public readonly ?CarbonImmutable $birthDate = null,
        public readonly ?string $gender = null,
        public readonly ?string $address = null,
        public readonly ?string $notes = null,
        public readonly MemberStatus $status = MemberStatus::Active,
        public readonly ?CardStatus $cardStatus = null,
        public readonly ?CarbonImmutable $joinedAt = null,
        public readonly ?string $cardNumber = null,
        public readonly ?string $password = null,
    ) {}
}
