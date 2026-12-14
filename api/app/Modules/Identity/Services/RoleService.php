<?php

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Repositories\Contracts\RoleRepositoryContract;
use Illuminate\Support\Collection;

class RoleService
{
    public function __construct(
        private readonly RoleRepositoryContract $roles,
    ) {}

    /**
     * @return Collection<int, Role>
     */
    public function list(): Collection
    {
        return $this->roles->all();
    }

    /**
     * @param  array<int, string>  $permissionSlugs
     *
     * @throws DomainRuleViolationException
     */
    public function updatePermissions(int $roleId, array $permissionSlugs): Role
    {
        $role = $this->roles->findById($roleId);

        if ($role === null) {
            throw DomainRuleViolationException::because('Role not found.');
        }

        if ($role->slug === Role::ADMIN) {
            throw DomainRuleViolationException::because('The admin role always grants every permission and cannot be modified.');
        }

        $permissions = $this->roles->permissionsBySlugs($permissionSlugs);

        if ($permissions->count() !== count(array_unique($permissionSlugs))) {
            throw DomainRuleViolationException::because('One or more permissions are unknown.');
        }

        $this->roles->syncPermissions($role, $permissions);
        $role->load('permissions');

        return $role;
    }
}
