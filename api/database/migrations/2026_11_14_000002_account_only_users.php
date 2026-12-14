<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Identity-only users: the users table holds login credentials and role, not
 * personal profile data. Names live on the member/staff profiles; email and
 * phone are login identifiers and remain on users.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropUnique(['phone']);
            $table->dropColumn(['email', 'phone']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
        });

        Schema::table('members', function (Blueprint $table) {
            $table->string('email', 255)->nullable()->after('last_name');
            $table->string('phone', 40)->nullable()->after('email');
            $table->unique('email');
            $table->unique('phone');
        });

        // Best-effort backfill from the linked identity user.
        foreach (DB::table('members')->whereNotNull('user_id')->get() as $member) {
            $user = DB::table('users')->where('id', $member->user_id)->first();

            if ($user !== null) {
                DB::table('members')->where('id', $member->id)->update([
                    'email' => $user->email,
                    'phone' => $user->phone,
                ]);
            }
        }
    }
};
