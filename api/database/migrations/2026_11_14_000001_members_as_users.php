<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Makes every member a first-class user of the application.
 *
 *  - adds the `member` role
 *  - links members to their identity user (members.user_id)
 *  - moves portal passwords from members to users
 *  - renames members.member_code to members.code
 *  - replaces the card_lost boolean with an explicit card_status
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 255)->nullable()->change();
            $table->string('password')->nullable()->change();
        });

        $this->seedMemberRole();

        Schema::table('members', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->renameColumn('member_code', 'code');
            $table->string('card_status', 20)->default('active')->after('status');
        });

        // Preserve the old boolean state on the new explicit status.
        DB::table('members')->where('card_lost', true)->update(['card_status' => 'lost']);

        $this->linkMembersToUsers();

        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('card_lost');
            $table->dropColumn('password');
            $table->unique('user_id');
        });

        // Users.phone is the member-portal login identifier, so it must be
        // unique when present. Normalise duplicates before adding the index.
        $this->deduplicateUserPhones();

        Schema::table('users', function (Blueprint $table) {
            $table->unique('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);
        });

        Schema::table('members', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropConstrainedForeignId('user_id');
            $table->string('password')->nullable()->after('email');
            $table->boolean('card_lost')->default(false)->after('status');
        });

        DB::table('members')->where('card_status', '!=', 'active')->update(['card_lost' => true]);

        Schema::table('members', function (Blueprint $table) {
            $table->renameColumn('code', 'member_code');
            $table->dropColumn('card_status');
        });

        DB::table('roles')->where('slug', 'member')->delete();
    }

    private function seedMemberRole(): void
    {
        $exists = DB::table('roles')->where('slug', 'member')->exists();

        if (! $exists) {
            DB::table('roles')->insert([
                'name' => 'Member',
                'slug' => 'member',
                'label' => 'Gym member / portal access',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function linkMembersToUsers(): void
    {
        $memberRoleId = (int) DB::table('roles')->where('slug', 'member')->value('id');

        DB::table('members')->orderBy('id')->chunkById(200, function ($members) use ($memberRoleId): void {
            foreach ($members as $member) {
                $email = $member->email !== null ? mb_strtolower((string) $member->email) : null;
                $phone = $member->phone !== null ? (string) $member->phone : null;

                // Reuse an existing member user when the email already belongs
                // to a member account. Staff accounts are never reused.
                $userId = null;

                if ($email !== null) {
                    $userId = DB::table('users')
                        ->whereRaw('lower(email) = ?', [$email])
                        ->where('role_id', $memberRoleId)
                        ->value('id');
                }

                if ($userId === null && $phone !== null) {
                    $userId = DB::table('users')
                        ->where('phone', $phone)
                        ->where('role_id', $memberRoleId)
                        ->value('id');
                }

                if ($userId === null) {
                    $userId = DB::table('users')->insertGetId([
                        'name' => trim($member->first_name.' '.$member->last_name),
                        // Never steal an identity that already belongs to a
                        // staff account; the member keeps their profile contact
                        // details and can have the login details filled in later.
                        'email' => $email !== null && ! DB::table('users')->whereRaw('lower(email) = ?', [$email])->exists()
                            ? $email
                            : null,
                        'phone' => $phone !== null && ! DB::table('users')->where('phone', $phone)->exists()
                            ? $phone
                            : null,
                        'password' => $member->password,
                        'role_id' => $memberRoleId,
                        'is_active' => $member->status !== 'inactive',
                        'created_at' => $member->created_at ?? now(),
                        'updated_at' => $member->updated_at ?? now(),
                    ]);
                }

                DB::table('members')->where('id', $member->id)->update(['user_id' => $userId]);
            }
        });
    }

    private function deduplicateUserPhones(): void
    {
        $duplicates = DB::table('users')
            ->select('phone')
            ->whereNotNull('phone')
            ->groupBy('phone')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('phone');

        foreach ($duplicates as $phone) {
            $ids = DB::table('users')
                ->where('phone', $phone)
                ->orderBy('id')
                ->pluck('id')
                ->skip(1);

            DB::table('users')->whereIn('id', $ids)->update(['phone' => null]);
        }
    }
};
