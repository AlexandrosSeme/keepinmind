<?php

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Identity\DTOs\NewUserData;
use App\Modules\Identity\DTOs\UpdateUserData;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Repositories\Contracts\UserRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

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
        if ($this->users->emailExists($data->email)) {
            throw DomainRuleViolationException::because('The email address is already in use.');
        }

        return $this->users->create([
            'email' => $data->email,
            'password' => $data->password,
            'role_id' => $data->roleId,
            'phone' => $data->phone,
            'is_active' => $data->isActive,
        ]);
    }

    /**
     * @throws DomainRuleViolationException
     */
    public function update(User $user, UpdateUserData $data, User $actor): User
    {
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

        return $this->users->update($user, $attributes);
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

        $user->tokens()->delete();
        $this->users->softDelete($user);
    }

    public function findById(int $id): ?User
    {
        return $this->users->findById($id);
    }
}
