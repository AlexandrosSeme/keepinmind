<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Commands;

use App\Modules\Attendance\Services\AttendanceService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Removes the extra valid entrance written when the same arrival was posted
 * twice within a couple of minutes. A later visit after the presence window
 * stays untouched.
 */
class DropDuplicateCheckins extends Command
{
    protected $signature = 'attendance:drop-duplicate-checkins
                            {--date= : Day to clean (YYYY-MM-DD). Defaults to today}
                            {--within=120 : Seconds between two admitted logs that still count as one arrival}
                            {--dry-run : List the extra rows without deleting them}';

    protected $description = 'Deletes duplicate admitted check-ins written for the same arrival';

    public function handle(): int
    {
        $date = $this->option('date') ?: today()->toDateString();
        $within = max(1, (int) $this->option('within'));
        $dryRun = (bool) $this->option('dry-run');

        $logs = DB::table('entrance_logs')
            ->whereDate('created_at', $date)
            ->whereNotNull('member_id')
            ->whereIn('validation_status', ['valid', 'expiring_soon'])
            ->orderBy('member_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'member_id', 'member_name', 'created_at']);

        $extraLogIds = [];
        $keep = null;
        foreach ($logs as $log) {
            if (
                $keep !== null
                && (int) $keep->member_id === (int) $log->member_id
                && abs(Carbon::parse((string) $keep->created_at)->diffInSeconds(Carbon::parse((string) $log->created_at))) <= $within
            ) {
                $extraLogIds[] = (int) $log->id;
                $this->line(sprintf(
                    'log #%d %s %s duplicates #%d %s',
                    $log->id,
                    $log->member_name,
                    $log->created_at,
                    $keep->id,
                    $keep->created_at,
                ));
                continue;
            }
            $keep = $log;
        }

        $visits = DB::table('visits')
            ->whereDate('checked_in_at', $date)
            ->orderBy('member_id')
            ->orderBy('checked_in_at')
            ->orderBy('id')
            ->get(['id', 'member_id', 'checked_in_at']);

        $extraVisitIds = [];
        $keepVisit = null;
        foreach ($visits as $visit) {
            if (
                $keepVisit !== null
                && (int) $keepVisit->member_id === (int) $visit->member_id
                && abs(Carbon::parse((string) $keepVisit->checked_in_at)->diffInSeconds(Carbon::parse((string) $visit->checked_in_at))) <= $within
            ) {
                $extraVisitIds[] = (int) $visit->id;
                $this->line(sprintf(
                    'visit #%d member %d %s duplicates #%d %s',
                    $visit->id,
                    $visit->member_id,
                    $visit->checked_in_at,
                    $keepVisit->id,
                    $keepVisit->checked_in_at,
                ));
                continue;
            }
            $keepVisit = $visit;
        }

        if ($extraLogIds === [] && $extraVisitIds === []) {
            $this->info(sprintf('No duplicate check-ins on %s (window %ds, presence %d min).', $date, $within, AttendanceService::PRESENCE_MINUTES));

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->info(sprintf('Dry run: %d extra logs, %d extra visits.', count($extraLogIds), count($extraVisitIds)));

            return self::SUCCESS;
        }

        DB::transaction(function () use ($extraLogIds, $extraVisitIds): void {
            if ($extraLogIds !== []) {
                DB::table('entrance_logs')->whereIn('id', $extraLogIds)->delete();
            }
            if ($extraVisitIds !== []) {
                DB::table('visits')->whereIn('id', $extraVisitIds)->delete();
            }
        });

        $this->info(sprintf('Deleted %d extra logs and %d extra visits on %s.', count($extraLogIds), count($extraVisitIds), $date));

        return self::SUCCESS;
    }
}
