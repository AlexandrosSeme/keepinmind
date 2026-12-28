<?php

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Identity\DTOs\NewUserData;
use App\Modules\Identity\DTOs\UpdateUserData;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Repositories\Contracts\UserRepositoryContract;
use App\Modules\Staff\Models\Enums\StaffPosition;
use App\Modules\Staff\Models\StaffMember;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function __construct(
        private readonly UserRepositoryContract $users,
    ) {}

    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return $this->users->paginate($params);
    }

    /**
     * @throws DomainRuleViolationException
     */
    public function create(NewUserData $data): User
    {
        User::purgeTrashedMatching($data->email, $data->phone);

        if ($this->users->emailExists($data->email)) {
            throw DomainRuleViolationException::because('The email address is already in use.');
        }

        return DB::transaction(function () use ($data): User {
            $user = $this->users->create([
                'email' => $data->email,
                'password' => $data->password,
                'role_id' => $data->roleId,
                'phone' => $data->phone,
                'is_active' => $data->isActive,
            ]);

            $this->syncStaffProfile($user, $data->name, $data->roleId);

            return $user->loadMissing(['role', 'staffMember']);
        });
    }

    /**
     * @throws DomainRuleViolationException
     */
    public function update(User $user, UpdateUserData $data, User $actor): User
    {
        User::purgeTrashedMatching($data->email, $data->phone);

        if ($this->users->emailExists($data->email, $user->id)) {
            throw DomainRuleViolationException::because('The email address is already in use.');
        }

        if ($user->id === $actor->id && $data->isActive === false) {
            throw DomainRuleViolationException::because('You cannot deactivate your own account.');
        }

        $attributes = [
            'email' => $data->email,
            'phone' => $data->phone,
        ];

        if ($data->password !== null && $data->password !== '') {
            $attributes['password'] = $data->password;
        }

        if ($data->roleId !== null) {
            $attributes['role_id'] = $data->roleId;
        }

        if ($data->isActive !== null) {
            $attributes['is_active'] = $data->isActive;
        }

        $updated = $this->users->update($user, $attributes);
        $this->syncStaffProfile($updated, $data->name, $data->roleId ?? $updated->role_id);

        // refresh() after the account save can leave a stale staff profile on
        // the model; reload it so the response carries the name just stored.
        $updated->unsetRelation('staffMember');
        $updated->unsetRelation('member');

        return $updated->loadMissing(['role', 'staffMember']);
    }

    /**
     * @throws DomainRuleViolationException
     */
    public function delete(User $user, User $actor): void
    {
        if ($user->id === $actor->id) {
            throw DomainRuleViolationException::because('You cannot delete your own account.');
        }

        if ($user->isAdmin() && ! $actor->isAdmin()) {
            throw DomainRuleViolationException::because('Only a developer admin can delete an admin account.');
        }

        $user->staffMember()->withTrashed()->get()->each->forceDelete();
        $user->removeLogin();
    }

    /**
     * The users table has no name. The staff profile is what the users page shows.
     */
    private function syncStaffProfile(User $user, ?string $name, ?int $roleId): void
    {
        $name = is_string($name) ? trim($name) : '';
        if ($name === '') {
            return;
        }

        $parts = preg_split('/\s+/', $name, 2) ?: [];
        $first = $parts[0] ?? $name;
        $last = $parts[1] ?? '';
        $slug = Role::query()->whereKey($roleId)->value('slug');
        $position = match ($slug) {
            Role::TRAINER => StaffPosition::Trainer->value,
            Role::RECEPTIONIST => StaffPosition::Receptionist->value,
            Role::MANAGER, Role::ADMIN => StaffPosition::Manager->value,
            default => StaffPosition::Other->value,
        };

        $profile = StaffMember::withTrashed()->where('user_id', $user->id)->first();

        if ($profile === null) {
            StaffMember::query()->create([
                'user_id' => $user->id,
                'first_name' => $first,
                'last_name' => $last !== '' ? $last : $first,
                'position' => $position,
                'email' => $user->email,
                'is_active' => (bool) $user->is_active,
            ]);

            return;
        }

        if ($profile->trashed()) {
            $profile->restore();
        }

        $profile->fill([
            'first_name' => $first,
            'last_name' => $last !== '' ? $last : $first,
            'position' => $position,
            'email' => $user->email,
            'is_active' => (bool) $user->is_active,
        ])->save();
    }

    public function findById(int $id): ?User
    {
        return $this->users->findById($id);
    }
}
