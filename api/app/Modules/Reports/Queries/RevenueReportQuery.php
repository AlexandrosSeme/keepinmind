<?php

declare(strict_types=1);

namespace App\Modules\Reports\Queries;

use App\Modules\Finance\Repositories\Contracts\InvoiceRepositoryContract;
use App\Modules\Memberships\Repositories\Contracts\MembershipRepositoryContract;
use App\Modules\Payments\Repositories\Contracts\PaymentRepositoryContract;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Revenue report: payments, refunds, expenses, VAT and net profit for a period.
 */
class RevenueReportQuery
{
    public function __construct(
        private readonly PaymentRepositoryContract $payments,
        private readonly InvoiceRepositoryContract $invoices,
        private readonly MembershipRepositoryContract $memberships,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function get(string $from, string $to): array
    {
        $fromDate = CarbonImmutable::parse($from)->startOfDay();
        $toDate = CarbonImmutable::parse($to)->endOfDay();

        $chargesCents = $this->sumPayments('charge', $fromDate, $toDate);
        $refundsCents = $this->sumPayments('refund', $fromDate, $toDate);
        $expensesCents = (int) DB::table('expenses')
            ->whereBetween('spent_at', [$fromDate->toDateString(), $toDate->toDateString()])
            ->sum('amount_cents');
        $vatCents = (int) DB::table('invoices')
            ->whereBetween('issue_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->where('status', '!=', 'void')
            ->sum('vat_cents');

        return [
            'period' => ['from' => $fromDate->toDateString(), 'to' => $toDate->toDateString()],
            'summary' => [
                'charges_cents' => $chargesCents,
                'refunds_cents' => $refundsCents,
                'net_revenue_cents' => $chargesCents - $refundsCents,
                'expenses_cents' => $expensesCents,
                'net_profit_cents' => $chargesCents - $refundsCents - $expensesCents,
                'vat_cents' => $vatCents,
                'membership_sales_cents' => $this->membershipSalesCents($fromDate, $toDate),
                'invoices_issued' => $this->invoicesIssued($fromDate, $toDate),
                'invoices_paid' => $this->invoicesPaid($fromDate, $toDate),
            ],
            'by_method' => $this->payments->revenueByMethod($fromDate->toDateTimeString(), $toDate->toDateTimeString()),
            'monthly' => $this->monthlySeries($fromDate, $toDate),
            'by_plan' => $this->salesByPlan($fromDate, $toDate),
        ];
    }

    private function sumPayments(string $type, CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) DB::table('payments')
            ->where('type', $type)
            ->whereBetween('paid_at', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->sum('amount_cents');
    }

    private function membershipSalesCents(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) DB::table('memberships')
            ->whereBetween('memberships.created_at', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->sum('memberships.price_cents');
    }

    private function invoicesIssued(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) DB::table('invoices')
            ->whereBetween('issue_date', [$from->toDateString(), $to->toDateString()])
            ->count();
    }

    private function invoicesPaid(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) DB::table('invoices')
            ->whereBetween('issue_date', [$from->toDateString(), $to->toDateString()])
            ->where('status', 'paid')
            ->count();
    }

    /**
     * Net revenue and expenses per month of the period.
     *
     * @return array<int, array{month: string, revenue_cents: int, expenses_cents: int}>
     */
    private function monthlySeries(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $revenue = DB::table('payments')
            ->whereBetween('paid_at', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->selectRaw("SUBSTR(CAST(paid_at AS CHAR), 1, 7) as month")
            ->selectRaw("SUM(CASE WHEN type = 'charge' THEN amount_cents ELSE -amount_cents END) as revenue_cents")
            ->groupBy('month');

        $expenses = DB::table('expenses')
            ->whereBetween('spent_at', [$from->toDateString(), $to->toDateString()])
            ->selectRaw("SUBSTR(CAST(spent_at AS CHAR), 1, 7) as month")
            ->selectRaw('SUM(amount_cents) as expenses_cents')
            ->groupBy('month');

        $rows = $revenue->get()->keyBy('month')
            ->merge($expenses->get()->keyBy('month'))
            ->sortBy('month');

        return $rows->map(fn ($row) => [
            'month' => $row->month,
            'revenue_cents' => (int) ($row->revenue_cents ?? 0),
            'expenses_cents' => (int) ($row->expenses_cents ?? 0),
        ])->values()->all();
    }

    /**
     * @return array<int, array{plan: string, sales: int, revenue_cents: int}>
     */
    private function salesByPlan(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = DB::table('memberships')
            ->join('membership_plans', 'membership_plans.id', '=', 'memberships.plan_id')
            ->whereBetween('memberships.created_at', [$from->toDateTimeString(), $to->toDateTimeString()])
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
