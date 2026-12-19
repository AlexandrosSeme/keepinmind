<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Queries;

use App\Modules\Attendance\Repositories\Contracts\VisitRepositoryContract;
use App\Modules\Classes\Repositories\Contracts\ClassSessionRepositoryContract;
use App\Modules\Finance\Repositories\Contracts\InvoiceRepositoryContract;
use App\Modules\Members\Repositories\Contracts\MemberRepositoryContract;
use App\Modules\Memberships\Repositories\Contracts\MembershipPlanRepositoryContract;
use App\Modules\Memberships\Repositories\Contracts\MembershipRepositoryContract;
use App\Modules\Payments\Repositories\Contracts\PaymentRepositoryContract;
use App\Modules\Settings\Services\SettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Read-side aggregation for the dashboard. Every number is computed from the
 * database — nothing is hardcoded or cached in the frontend.
 */
class DashboardStatsQuery
{
    public function __construct(
        private readonly MemberRepositoryContract $members,
        private readonly MembershipRepositoryContract $memberships,
        private readonly MembershipPlanRepositoryContract $plans,
        private readonly PaymentRepositoryContract $payments,
        private readonly InvoiceRepositoryContract $invoices,
        private readonly VisitRepositoryContract $visits,
        private readonly ClassSessionRepositoryContract $sessions,
        private readonly SettingsService $settings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $today = CarbonImmutable::today();
        $expiringDays = \App\Modules\Memberships\Support\ExpiringSoon::days();
        $expiringWindow = CarbonImmutable::today()->addDays(max(0, $expiringDays));

        return [
            'members' => [
                'total' => $this->countMembers(),
                'active' => $this->countMembersByStatus('active'),
                'inactive' => $this->countMembersByStatus('inactive'),
                'blacklisted' => $this->countMembersByStatus('blacklisted'),
                'with_active_membership' => $this->countMembersWithActiveMembership(),
                'expiring_soon' => $expiringDays < 1 ? 0 : $this->countExpiringMemberships($today->toDateString(), $expiringWindow->toDateString()),
                'with_debts' => $this->invoices->debtSummary()['members'],
                'new_this_month' => $this->countNewMembersThisMonth(),
            ],
            'revenue' => [
                'this_month_cents' => $this->payments->monthlyRevenue(1)[0]['revenue_cents'] ?? 0,
                'series' => $this->payments->monthlyRevenue(6),
                'pending_cents' => $this->invoices->debtSummary()['open_cents'],
                'overdue_cents' => $this->invoices->debtSummary()['overdue_cents'],
            ],
            'attendance' => [
                'visits_today' => $this->visitsToday(),
                'currently_inside' => $this->visits->countOpenVisits(),
            ],
            'expiring_memberships' => $expiringDays < 1 ? [] : $this->serializeExpiring($today->toDateString(), $expiringWindow->toDateString()),
            'debts' => [
                'summary' => $this->invoices->debtSummary(),
                'invoices' => $this->serializeDebts(8),
            ],
            'member_distribution' => $this->membershipsByPlan(),
            'top_members' => $this->topMembers(),
            'upcoming_sessions' => $this->serializeSessions(),
        ];
    }

    private function countMembers(): int
    {
        return (int) DB::table('members')->whereNull('deleted_at')->count();
    }

    private function countMembersByStatus(string $status): int
    {
        return (int) DB::table('members')->where('status', $status)->whereNull('deleted_at')->count();
    }

    private function countMembersWithActiveMembership(): int
    {
        return (int) DB::table('memberships')
            ->join('members', 'members.id', '=', 'memberships.member_id')
            ->whereNull('members.deleted_at')
            ->where('memberships.status', 'active')
            ->whereDate('memberships.ends_at', '>=', today()->toDateString())
            ->distinct('memberships.member_id')
            ->count('memberships.member_id');
    }

    private function countExpiringMemberships(string $from, string $to): int
    {
        return (int) DB::table('memberships')
            ->whereIn('status', ['active', 'frozen'])
            ->whereBetween('ends_at', [$from, $to])
            ->count();
    }

    private function countNewMembersThisMonth(): int
    {
        return (int) DB::table('members')
            ->whereNull('deleted_at')
            ->whereBetween('joined_at', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])
            ->count();
    }

    private function visitsToday(): int
    {
        return (int) DB::table('visits')->whereDate('checked_in_at', today()->toDateString())->count();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function serializeExpiring(string $from, string $to): array
    {
        return $this->memberships->expiringBetween($from, $to, 8)->map(fn ($membership) => [
            'id' => $membership->id,
            'member' => $membership->member?->first_name.' '.$membership->member?->last_name,
            'code' => $membership->member?->code,
            'plan' => $membership->plan?->name,
            'ends_at' => $membership->ends_at->toDateString(),
            'days_left' => max(0, (int) today()->diffInDays($membership->ends_at, false)),
        ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function serializeDebts(int $limit): array
    {
        return $this->invoices->openDebts($limit)->map(fn ($invoice) => [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'member' => $invoice->member?->first_name.' '.$invoice->member?->last_name,
            'code' => $invoice->member?->code,
            'balance_cents' => $invoice->balanceCents(),
            'balance' => $invoice->balanceCents() / 100,
            'due_date' => $invoice->due_date->toDateString(),
            'is_overdue' => $invoice->due_date->isPast(),
            'status' => $invoice->status->value,
        ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function membershipsByPlan(): array
    {
        return DB::table('memberships')
            ->join('membership_plans', 'membership_plans.id', '=', 'memberships.plan_id')
            ->whereIn('memberships.status', ['active', 'frozen'])
            ->whereDate('memberships.ends_at', '>=', today()->toDateString())
            ->groupBy('membership_plans.id', 'membership_plans.name')
            ->selectRaw('membership_plans.id as plan_id')
            ->selectRaw('membership_plans.name as plan_name')
            ->selectRaw('COUNT(*) as memberships_count')
            ->get()
            ->map(fn ($row) => [
                'plan_id' => (int) $row->plan_id,
                'plan' => $row->plan_name,
                'count' => (int) $row->memberships_count,
            ])
            ->all();
    }

    /**
     * Most active members over the last 30 days (reference leaderboard).
     *
     * @return array<int, array<string, mixed>>
     */
    private function topMembers(): array
    {
        return DB::table('visits')
            ->join('members', 'members.id', '=', 'visits.member_id')
            ->whereNull('members.deleted_at')
            ->where('visits.checked_in_at', '>=', CarbonImmutable::now()->subDays(30))
            ->selectRaw('members.id as member_id')
            ->selectRaw('members.first_name')
            ->selectRaw('members.last_name')
            ->selectRaw('COUNT(*) as visits')
            ->groupBy('members.id', 'members.first_name', 'members.last_name')
            ->orderByDesc('visits')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'member_id' => (int) $row->member_id,
                'full_name' => trim((string) $row->first_name.' '.(string) $row->last_name),
                'visits' => (int) $row->visits,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function serializeSessions(): array
    {
        return $this->sessions->upcoming(5)->map(fn ($session) => [
            'id' => $session->id,
            'type' => $session->classType?->name,
            'color' => $session->classType?->color,
            'trainer' => $session->trainer?->first_name.' '.$session->trainer?->last_name,
            'starts_at' => $session->starts_at->toIso8601String(),
            'capacity' => $session->capacity,
            'booked' => $session->bookedCount(),
            'status' => $session->status->value,
        ])->all();
    }
}
