<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gym managers edit business settings from the staff app. The settings API
 * is gated by settings.manage, which previously belonged only to admins.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_permission')) {
            return;
        }

        $managerId = DB::table('roles')->where('slug', 'manager')->value('id');
        $permissionId = DB::table('permissions')->where('slug', 'settings.manage')->value('id');

        if ($managerId === null || $permissionId === null) {
            return;
        }

        $exists = DB::table('role_permission')
            ->where('role_id', $managerId)
            ->where('permission_id', $permissionId)
            ->exists();

        if (! $exists) {
            DB::table('role_permission')->insert([
                'role_id' => $managerId,
                'permission_id' => $permissionId,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_permission')) {
            return;
        }

        $managerId = DB::table('roles')->where('slug', 'manager')->value('id');
        $permissionId = DB::table('permissions')->where('slug', 'settings.manage')->value('id');

        if ($managerId === null || $permissionId === null) {
            return;
        }

        DB::table('role_permission')
            ->where('role_id', $managerId)
            ->where('permission_id', $permissionId)
            ->delete();
    }
};
