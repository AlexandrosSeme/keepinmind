<?php

declare(strict_types=1);

namespace App\Modules\Identity\Repositories\Eloquent;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Repositories\Contracts\UserRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class UserRepository implements UserRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return User::query()
            ->with(['role', 'staffMember', 'member'])
            ->when($params->search !== null, function ($query) use ($params) {
                $term = '%'.$params->search.'%';
                $query->where(fn ($q) => $q
                    ->where('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhereHas('staffMember', fn ($staff) => $staff
                        ->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term))
                    ->orWhereHas('member', fn ($member) => $member
                        ->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)));
            })
            ->when(isset($params->filters['role']), fn ($query) => $query->whereHas(
                'role',
                fn ($q) => $q->where('slug', $params->filters['role']),
            ), fn ($query) => $query->whereHas(
                'role',
                fn ($q) => $q->where('slug', '!=', Role::MEMBER),
            ))
            ->when(isset($params->filters['status']), function ($query) use ($params) {
                if ($params->filters['status'] === 'inactive') {
                    $query->where('is_active', false);
                } else {
                    $query->where('is_active', true);
                }
            })
            ->orderBy(
                match (true) {
                    $params->sort === 'role' => 'role_id',
                    in_array($params->sort, ['email', 'phone', 'is_active', 'last_sign_in_at', 'created_at'], true) => $params->sort,
                    default => 'created_at',
                },
                $params->direction,
            )
            ->paginate($params->perPage, page: $params->page);
    }

    public function findById(int $id): ?User
    {
        return User::query()->with(['role.permissions', 'staffMember', 'member'])->find($id);
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()->with(['role.permissions', 'staffMember', 'member'])->where('email', $email)->first();
    }

    public function create(array $attributes): User
    {
        return DB::transaction(function () use ($attributes) {
            return User::query()->create($attributes);
        });
    }

    public function update(User $user, array $attributes): User
    {
        $user->fill($attributes)->save();

        return $user->refresh();
    }

    public function softDelete(User $user): void
    {
        $user->removeLogin();
    }

    public function emailExists(string $email, ?int $ignoreUserId = null): bool
    {
        // Unique email includes soft-deleted rows, so a leftover login still counts.
        return User::withTrashed()
            ->where('email', $email)
            ->when($ignoreUserId !== null, fn ($query) => $query->where('id', '!=', $ignoreUserId))
            ->exists();
    }
}
