<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $signupIds = DB::table('members')
            ->where('notes', 'like', '%Signed up from the portal%')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('memberships')
                    ->whereColumn('memberships.member_id', 'members.id')
                    ->where('memberships.status', '!=', 'cancelled');
            })
            ->pluck('id');

        if ($signupIds->isEmpty()) {
            return;
        }

        $alreadyApproved = DB::table('portal_devices')
            ->where('status', 'approved')
            ->whereIn('member_id', $signupIds)
            ->pluck('member_id')
            ->unique()
            ->all();

        $query = DB::table('portal_devices')
            ->whereIn('member_id', $signupIds)
            ->where('status', 'pending');

        if ($alreadyApproved !== []) {
            $query->whereNotIn('member_id', $alreadyApproved);
        }

        $query->update([
            'status' => 'approved',
            'approved_at' => now(),
        ]);
    }

    public function down(): void
    {
        // The first signup phone stays approved; reversing this would lock those members out.
    }
};
