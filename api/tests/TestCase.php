<?php

declare(strict_types=1);

namespace Tests;

use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\PortalDevice;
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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function portalPhoneLogin(array $overrides = []): array
    {
        return array_merge([
            'phone' => '6971234567',
            'pin' => '2580',
            'device_id' => 'test-device',
        ], $overrides);
    }

    protected function assignPortalPin(Member $member, string $pin = '2580'): void
    {
        $member->loadMissing('user');
        $member->user?->forceFill([
            'portal_pin' => $pin,
            'portal_pin_attempts' => 0,
            'portal_pin_locked_until' => null,
        ])->save();
    }

    protected function approvePortalDevices(?Member $member = null): void
    {
        PortalDevice::query()
            ->when($member !== null, fn ($query) => $query->where('member_id', $member->id))
            ->update([
                'status' => PortalDevice::STATUS_APPROVED,
                'approved_at' => now(),
            ]);
    }
}
