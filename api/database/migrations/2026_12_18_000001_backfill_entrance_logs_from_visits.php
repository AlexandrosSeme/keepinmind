<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The gym dashboard reads entrance_logs. Older installs only stored admitted
 * check-ins in visits, so the charts and the live feed stayed empty.
 * This copies those visits across. It does not add or change columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('visits') || ! Schema::hasTable('entrance_logs')) {
            return;
        }

        DB::table('visits')->orderBy('id')->chunkById(200, function ($visits): void {
            foreach ($visits as $visit) {
                $stamp = (string) $visit->checked_in_at;
                $at = Carbon::parse($stamp);
                $already = DB::table('entrance_logs')
                    ->where('member_id', $visit->member_id)
                    ->where(function ($query) use ($visit, $at): void {
                        $query->where('notes', 'backfill:visit:'.$visit->id)
                            ->orWhereBetween('created_at', [
                                $at->copy()->subMinutes(2)->toDateTimeString(),
                                $at->copy()->addMinutes(2)->toDateTimeString(),
                            ]);
                    })
                    ->exists();
                if ($already) {
                    continue;
                }

                $member = DB::table('members')->where('id', $visit->member_id)->first();
                $endsAt = $visit->membership_id
                    ? DB::table('memberships')->where('id', $visit->membership_id)->value('ends_at')
                    : null;
                $daysLeft = $this->daysLeft($stamp, $endsAt);
                $expiring = $daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 14;
                $expired = $daysLeft !== null && $daysLeft < 0;

                DB::table('entrance_logs')->insert([
                    'member_id' => $visit->member_id,
                    'membership_id' => $visit->membership_id,
                    'member_name' => $member
                        ? trim($member->first_name.' '.$member->last_name)
                        : null,
                    'member_phone' => $member->phone ?? null,
                    'member_status' => $expired ? 'expired' : ($expiring ? 'expiring_soon' : 'active'),
                    'validation_status' => $expired ? 'invalid' : ($expiring ? 'expiring_soon' : 'valid'),
                    'validation_message' => $expired
                        ? 'Subscription had ended.'
                        : ($expiring ? 'Subscription expires within 14 days.' : 'Active subscription.'),
                    'entrance_type' => in_array($visit->method, ['qr', 'self_scan'], true) ? 'qr_scan' : 'manual',
                    'notes' => 'backfill:visit:'.$visit->id,
                    'created_at' => $stamp,
                ]);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('entrance_logs')) {
            return;
        }

        DB::table('entrance_logs')->where('notes', 'like', 'backfill:visit:%')->delete();
    }

    private function daysLeft(string $checkedInAt, mixed $endsAt): ?int
    {
        if (! is_string($endsAt) || $endsAt === '') {
            return null;
        }

        $from = Carbon::parse($checkedInAt)->startOfDay();
        $until = Carbon::parse($endsAt)->startOfDay();

        return (int) $from->diffInDays($until, false);
    }
};
