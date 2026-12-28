<?php

declare(strict_types=1);

namespace App\Modules\Identity\DTOs;

use App\Core\Application\DTOs\DTO;

final class NewUserData extends DTO
{
    public function __construct(
        public readonly string $email,
        public readonly string $password,
        public readonly int $roleId,
        public readonly ?string $phone = null,
        public readonly bool $isActive = true,
        public readonly ?string $name = null,
    ) {}
}
