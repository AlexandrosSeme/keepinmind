<?php

declare(strict_types=1);

namespace App\Modules\Reports\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Membership report: sales, status distribution and freeze usage.
 */
class MembershipReportQuery
{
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
                'sales' => $this->countCreated($fromDate, $toDate),
                'sales_revenue_cents' => (int) DB::table('memberships')
                    ->whereBetween('created_at', [$fromDate.' 00:00:00', $toDate.' 23:59:59'])
                    ->sum('price_cents'),
                'renewal_rate' => $this->renewalRate($fromDate, $toDate),
                'active_now' => (int) DB::table('memberships')
                    ->where('status', 'active')
                    ->whereDate('ends_at', '>=', today()->toDateString())
                    ->count(),
                'frozen_now' => (int) DB::table('memberships')->where('status', 'frozen')->count(),
                'freeze_days_used' => (int) DB::table('memberships')->sum('freeze_days_used'),
            ],
            'by_status' => $this->byStatus(),
            'by_plan' => $this->salesByPlan($fromDate, $toDate),
        ];
    }

    private function countCreated(string $from, string $to): int
    {
        return (int) DB::table('memberships')
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->count();
    }

    /**
     * Share of members whose membership ended in the period and immediately
     * purchased another one (renewal within 30 days of the previous end).
     */
    private function renewalRate(string $from, string $to): float
    {
        $ended = DB::table('memberships as m')
            ->whereBetween('m.ends_at', [$from, $to])
            ->whereNotIn('m.status', ['cancelled'])
            ->count();

        if ($ended === 0) {
            return 0.0;
        }

        $renewalWindow = DB::connection()->getDriverName() === 'mysql'
            ? DB::raw("DATE_ADD(m.ends_at, INTERVAL 30 DAY)")
            : DB::raw("date(m.ends_at, '+30 days')");

        $renewed = DB::table('memberships as m')
            ->join('memberships as next', function ($join) use ($renewalWindow): void {
                $join->on('next.member_id', '=', 'm.member_id')
                    ->on('next.starts_at', '>', 'm.ends_at')
                    ->on('next.starts_at', '<=', $renewalWindow);
            })
            ->whereBetween('m.ends_at', [$from, $to])
            ->whereNotIn('m.status', ['cancelled'])
            ->distinct('m.id')
            ->count('m.id');

        return round($renewed / $ended * 100, 1);
    }

    /**
     * @return array<int, array{status: string, count: int}>
     */
    private function byStatus(): array
    {
        return DB::table('memberships')
            ->groupBy('status')
            ->selectRaw('status')
            ->selectRaw('COUNT(*) as count')
            ->get()
            ->map(fn ($row) => ['status' => $row->status, 'count' => (int) $row->count])
            ->all();
    }

    /**
     * @return array<int, array{plan: string, sales: int, revenue_cents: int}>
     */
    private function salesByPlan(string $from, string $to): array
    {
        $rows = DB::table('memberships')
            ->join('membership_plans', 'membership_plans.id', '=', 'memberships.plan_id')
            ->whereBetween('memberships.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->groupBy('membership_plans.id', 'membership_plans.name')
            ->selectRaw('membership_plans.name as plan')
            ->selectRaw('COUNT(*) as sales')
            ->selectRaw('SUM(memberships.price_cents) as revenue_cents')
            ->get();

        return $rows->map(fn ($row) => [
            'plan' => $row->plan,
            'sales' => (int) $row->sales,
            'revenue_cents' => (int) $row->revenue_cents,
        ])->all();
    }
}
