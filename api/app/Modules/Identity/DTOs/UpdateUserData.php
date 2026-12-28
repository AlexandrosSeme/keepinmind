<?php

declare(strict_types=1);

namespace App\Modules\Identity\DTOs;

use App\Core\Application\DTOs\DTO;

final class UpdateUserData extends DTO
{
    public function __construct(
        public readonly string $email,
        public readonly ?string $password = null,
        public readonly ?int $roleId = null,
        public readonly ?string $phone = null,
        public readonly ?bool $isActive = null,
        public readonly ?string $name = null,
    ) {}
}
