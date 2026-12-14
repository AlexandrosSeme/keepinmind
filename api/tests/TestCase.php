<?php

declare(strict_types=1);

namespace Tests;

use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * An administrator (the admin role bypasses the permission catalog).
     */
    protected function adminUser(): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => Role::ADMIN],
            ['name' => 'Administrator', 'label' => 'Full access'],
        );

        return User::query()->firstOrCreate(
            ['email' => 'test-admin@melos.local'],
            [
                'password' => 'password',
                'role_id' => $role->id,
            ],
        );
    }

    /**
     * A user whose (dynamic) role only carries the given permissions.
     * Permission rows are created on the fly because RefreshDatabase does
     * not run the seeders.
     *
     * @param  array<int, string>  $permissions
     */
    protected function userWithPermissions(array $permissions, string $email = 'limited@melos.local'): User
    {
        foreach ($permissions as $slug) {
            Permission::query()->firstOrCreate(
                ['slug' => $slug],
                ['description' => $slug.' permission', 'group' => 'test'],
            );
        }

        $role = Role::query()->create([
            'name' => 'Limited '.uniqid(),
            'slug' => 'limited-'.uniqid(),
            'label' => 'Test role',
        ]);

        $ids = Permission::query()->whereIn('slug', $permissions)->pluck('id');
        $role->permissions()->sync($ids);

        return User::query()->create([
            'email' => $email,
            'password' => 'password',
            'role_id' => $role->id,
        ]);
    }
}
