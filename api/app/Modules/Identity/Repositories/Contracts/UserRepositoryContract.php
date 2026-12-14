<?php

declare(strict_types=1);

namespace App\Modules\Identity\Repositories\Contracts;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Identity\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator;

    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    /**
     * @param  array<string, mixed>  $attributes  persistence-shape attributes
     */
    public function create(array $attributes): User;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): User;

    public function softDelete(User $user): void;

    public function emailExists(string $email, ?int $ignoreUserId = null): bool;
}
