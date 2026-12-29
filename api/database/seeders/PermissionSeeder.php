<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Seeds the permission catalog and the default role matrix.
 * The admin role bypasses permissions at runtime and is stored with the
 * full catalog for documentation purposes.
 */
class PermissionSeeder extends Seeder
{
    /**
     * @var array<string, array<int, array{string, string}>>  group => [ [slug, description], ... ]
     */
    private const CATALOG = [
        'dashboard' => [
            ['dashboard.view', 'View the dashboard and its statistics'],
        ],
        'members' => [
            ['members.view', 'View members'],
            ['members.create', 'Register new members'],
            ['members.update', 'Edit member profiles'],
            ['members.delete', 'Delete members'],
        ],
        'memberships' => [
            ['memberships.view', 'View membership plans and subscriptions'],
            ['memberships.create', 'Sell / renew memberships'],
            ['memberships.update', 'Freeze, cancel or adjust memberships'],
            ['memberships.delete', 'Delete membership records'],
        ],
        'payments' => [
            ['payments.view', 'View payments'],
            ['payments.create', 'Record payments'],
            ['payments.refund', 'Refund payments'],
        ],
        'finance' => [
            ['finance.view', 'View invoices, debts and expenses'],
            ['finance.manage', 'Manage invoices and expenses'],
        ],
        'attendance' => [
            ['attendance.view', 'View attendance and visits'],
            ['attendance.manage', 'Check members in and out'],
        ],
        'classes' => [
            ['classes.view', 'View class types and the schedule'],
            ['classes.manage', 'Manage class types, sessions and trainers'],
            ['classes.bookings', 'Book or cancel member bookings'],
        ],
        'staff' => [
            ['staff.view', 'View staff members'],
            ['staff.manage', 'Manage staff members'],
        ],
        'reports' => [
            ['reports.view', 'View reports'],
        ],
        'settings' => [
            ['settings.manage', 'Manage gym settings'],
        ],
        'users' => [
            ['users.view', 'View user accounts and roles'],
            ['users.manage', 'Manage user accounts, roles and permissions'],
        ],
        'notifications' => [
            ['notifications.view', 'View own notifications'],
            ['notifications.send', 'Send notifications'],
        ],
        'announcements' => [
            ['announcements.view', 'View announcements'],
            ['announcements.manage', 'Publish and manage announcements'],
        ],
    ];

    /**
     * @var array<string, array<int, string>>  role slug => permission slugs
     */
    private const ROLE_MATRIX = [
        'manager' => [
            'dashboard.view',
            'members.view', 'members.create', 'members.update', 'members.delete',
            'memberships.view', 'memberships.create', 'memberships.update',
            'payments.view', 'payments.create', 'payments.refund',
            'finance.view', 'finance.manage',
            'attendance.view', 'attendance.manage',
            'classes.view', 'classes.manage', 'classes.bookings',
            'staff.view', 'staff.manage',
            'reports.view',
            'settings.manage',
            'users.view', 'users.manage',
            'notifications.view', 'notifications.send',
            'announcements.view', 'announcements.manage',
        ],
        'receptionist' => [
            'dashboard.view',
            'members.view', 'members.create', 'members.update',
            'memberships.view', 'memberships.create',
            'payments.view', 'payments.create',
            'attendance.view', 'attendance.manage',
            'classes.view', 'classes.bookings',
            'notifications.view',
            'announcements.view',
        ],
        // Trainers run the same gym operations as managers.
        'trainer' => [
            'dashboard.view',
            'members.view', 'members.create', 'members.update', 'members.delete',
            'memberships.view', 'memberships.create', 'memberships.update',
            'payments.view', 'payments.create', 'payments.refund',
            'finance.view', 'finance.manage',
            'attendance.view', 'attendance.manage',
            'classes.view', 'classes.manage', 'classes.bookings',
            'staff.view', 'staff.manage',
            'reports.view',
            'settings.manage',
            'users.view', 'users.manage',
            'notifications.view', 'notifications.send',
            'announcements.view', 'announcements.manage',
        ],
        'member' => [],
    ];

    public function run(): void
    {
        $allSlugs = collect(self::CATALOG)
            ->flatten(1)
            ->map(fn (array $permission) => $permission[0])
            ->all();

        foreach (self::CATALOG as $group => $permissions) {
            foreach ($permissions as [$slug, $description]) {
                Permission::query()->updateOrCreate(
                    ['slug' => $slug],
                    ['description' => $description, 'group' => $group],
                );
            }
        }

        $roles = [
            ['name' => 'Administrator', 'slug' => Role::ADMIN, 'label' => 'Full access to every module'],
            ['name' => 'Manager', 'slug' => Role::MANAGER, 'label' => 'Runs the gym operation'],
            ['name' => 'Receptionist', 'slug' => Role::RECEPTIONIST, 'label' => 'Front desk operations'],
            ['name' => 'Trainer', 'slug' => Role::TRAINER, 'label' => 'Teaches classes'],
            ['name' => 'Member', 'slug' => Role::MEMBER, 'label' => 'Gym member / portal access'],
        ];

        foreach ($roles as $roleAttributes) {
            $role = Role::query()->updateOrCreate(['slug' => $roleAttributes['slug']], $roleAttributes);

            $slugs = $role->slug === Role::ADMIN ? $allSlugs : self::ROLE_MATRIX[$role->slug];
            $role->permissions()->sync(Permission::query()->whereIn('slug', $slugs)->pluck('id'));
        }
    }
}
