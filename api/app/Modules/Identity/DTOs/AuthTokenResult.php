<?php

declare(strict_types=1);

namespace App\Modules\Identity\DTOs;

use App\Modules\Identity\Models\User;

/**
 * Result of a successful login: the issued bearer token and its owner.
 */
final readonly class AuthTokenResult
{
    public function __construct(
        public User $user,
        public string $token,
        public ?string $expiresAt,
    ) {}
}
