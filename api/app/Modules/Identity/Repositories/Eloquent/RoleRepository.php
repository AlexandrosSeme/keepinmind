<?php

declare(strict_types=1);

namespace App\Modules\Identity\Repositories\Eloquent;

use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Repositories\Contracts\RoleRepositoryContract;
use Illuminate\Support\Collection;

class RoleRepository implements RoleRepositoryContract
{
    public function all(): Collection
    {
        return Role::query()->with('permissions')->orderBy('id')->get();
    }

    public function findById(int $id): ?Role
    {
        return Role::query()->with('permissions')->find($id);
    }

    public function findBySlug(string $slug): ?Role
    {
        return Role::query()->where('slug', $slug)->first();
    }

    public function permissionsBySlugs(array $permissionSlugs): Collection
    {
        return Permission::query()->whereIn('slug', $permissionSlugs)->get();
    }

    public function syncPermissions(Role $role, Collection $permissions): void
    {
        $role->permissions()->sync($permissions->pluck('id'));
    }
}
