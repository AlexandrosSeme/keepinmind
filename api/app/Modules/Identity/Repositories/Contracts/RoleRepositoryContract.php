<?php

declare(strict_types=1);

namespace App\Modules\Identity\Repositories\Contracts;

use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use Illuminate\Support\Collection;

interface RoleRepositoryContract
{
    /**
     * @return Collection<int, Role>
     */
    public function all(): Collection;

    public function findById(int $id): ?Role;

    public function findBySlug(string $slug): ?Role;

    /**
     * @param  array<int, string>  $permissionSlugs
     * @return Collection<int, Permission>
     */
    public function permissionsBySlugs(array $permissionSlugs): Collection;

    /**
     * @param  Collection<int, Permission>  $permissions
     */
    public function syncPermissions(Role $role, Collection $permissions): void;
}
