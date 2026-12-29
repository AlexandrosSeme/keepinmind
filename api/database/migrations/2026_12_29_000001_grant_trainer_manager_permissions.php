<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Trainers edit members and run the same gym operations as managers.
 * Existing databases keep the old view-only trainer matrix until this runs.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const PREVIOUS_TRAINER_PERMISSIONS = [
        'dashboard.view',
        'members.view',
        'memberships.view',
        'attendance.view',
        'classes.view',
        'classes.bookings',
        'announcements.view',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_permission')) {
            return;
        }

        $trainerId = DB::table('roles')->where('slug', 'trainer')->value('id');
        $managerId = DB::table('roles')->where('slug', 'manager')->value('id');

        if ($trainerId === null || $managerId === null) {
            return;
        }

        $permissionIds = DB::table('role_permission')
            ->where('role_id', $managerId)
            ->pluck('permission_id');

        foreach ($permissionIds as $permissionId) {
            $exists = DB::table('role_permission')
                ->where('role_id', $trainerId)
                ->where('permission_id', $permissionId)
                ->exists();

            if (! $exists) {
                DB::table('role_permission')->insert([
                    'role_id' => $trainerId,
                    'permission_id' => $permissionId,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_permission')) {
            return;
        }

        $trainerId = DB::table('roles')->where('slug', 'trainer')->value('id');

        if ($trainerId === null) {
            return;
        }

        $keepIds = DB::table('permissions')
            ->whereIn('slug', self::PREVIOUS_TRAINER_PERMISSIONS)
            ->pluck('id');

        DB::table('role_permission')
            ->where('role_id', $trainerId)
            ->whereNotIn('permission_id', $keepIds)
            ->delete();
    }
};
