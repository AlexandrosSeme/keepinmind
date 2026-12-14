<?php

declare(strict_types=1);

namespace App\Modules\Reports\Queries;

use App\Modules\Attendance\Repositories\Contracts\VisitRepositoryContract;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Attendance report: visits per day, peak hours and top members.
 */
class AttendanceReportQuery
{
    public function __construct(
        private readonly VisitRepositoryContract $visits,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function get(string $from, string $to): array
    {
        $fromDate = CarbonImmutable::parse($from)->toDateString();
        $toDate = CarbonImmutable::parse($to)->toDateString();

        return [
            'period' => ['from' => $fromDate, 'to' => $toDate],
            'summary' => [
                'total_visits' => (int) DB::table('visits')
                    ->whereBetween('checked_in_at', [$fromDate.' 00:00:00', $toDate.' 23:59:59'])
                    ->count(),
                'unique_members' => (int) DB::table('visits')
                    ->whereBetween('checked_in_at', [$fromDate.' 00:00:00', $toDate.' 23:59:59'])
                    ->distinct('member_id')
                    ->count('member_id'),
                'avg_duration_minutes' => $this->averageDurationMinutes($fromDate, $toDate),
            ],
            'per_day' => $this->visits->visitsPerDay($fromDate, $toDate),
            'per_hour' => $this->visits->visitsPerHour($fromDate, $toDate),
            'top_members' => $this->visits->topMembers($fromDate, $toDate, 10),
        ];
    }

    /**
     * Driver-aware average visit duration in minutes (SQLite / MySQL 8).
     */
    private function averageDurationMinutes(string $from, string $to): int
    {
        $expression = DB::connection()->getDriverName() === 'mysql'
            ? 'TIMESTAMPDIFF(MINUTE, checked_in_at, checked_out_at)'
            : "CAST((julianday(checked_out_at) - julianday(checked_in_at)) * 1440 AS INTEGER)";

        return (int) (DB::table('visits')
            ->whereBetween('checked_in_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->whereNotNull('checked_out_at')
            ->avg(DB::raw($expression)) ?? 0);
    }
}
