<?php

declare(strict_types=1);

namespace App\Modules\Payments\Repositories\Eloquent;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Payments\Models\Enums\PaymentType;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Repositories\Contracts\PaymentRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PaymentRepository implements PaymentRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return Payment::query()
            ->with(['member.user', 'invoice', 'original'])
            ->when($params->search !== null, function ($query) use ($params) {
                $term = '%'.$params->search.'%';
                $query->where(fn ($q) => $q
                    ->whereHas('member', fn ($m) => $m
                        ->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('code', 'like', $term))
                    ->orWhere('reference', 'like', $term));
            })
            ->when(isset($params->filters['method']), fn ($query) => $query->where('method', $params->filters['method']))
            ->when(isset($params->filters['type']), fn ($query) => $query->where('type', $params->filters['type']))
            ->when(isset($params->filters['member_id']), fn ($query) => $query->where('member_id', (int) $params->filters['member_id']))
            ->when(isset($params->filters['invoice_id']), fn ($query) => $query->where('invoice_id', (int) $params->filters['invoice_id']))
            ->when(isset($params->filters['from']), fn ($query) => $query->whereDate('paid_at', '>=', $params->filters['from']))
            ->when(isset($params->filters['to']), fn ($query) => $query->whereDate('paid_at', '<=', $params->filters['to']))
            ->orderBy($params->sort, $params->direction)
            ->paginate($params->perPage, page: $params->page);
    }

    public function findById(int $id): ?Payment
    {
        return Payment::query()->with(['member.user', 'invoice', 'membership.plan'])->find($id);
    }

    public function create(array $attributes): Payment
    {
        return DB::transaction(function () use ($attributes) {
            return Payment::query()->create($attributes);
        });
    }

    public function refundedCents(int $paymentId): int
    {
        return (int) Payment::query()
            ->where('refund_of', $paymentId)
            ->where('type', PaymentType::Refund->value)
            ->sum('amount_cents');
    }

    public function monthlyRevenue(int $months, ?int $memberId = null): array
    {
        // SUBSTR(CAST(... AS CHAR), 1, 7) yields "YYYY-MM" on both SQLite and MySQL 8.
        $rows = Payment::query()
            ->whereDate('paid_at', '>=', now()->subMonths($months - 1)->startOfMonth()->toDateString())
            ->when($memberId !== null, fn ($query) => $query->where('member_id', $memberId))
            ->selectRaw("SUBSTR(CAST(paid_at AS CHAR), 1, 7) as month")
            ->selectRaw("SUM(CASE WHEN type = 'charge' THEN amount_cents ELSE -amount_cents END) as revenue_cents")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return $rows->map(fn ($row) => ['month' => $row->month, 'revenue_cents' => (int) $row->revenue_cents])->all();
    }

    public function revenueByMethod(string $from, string $to): array
    {
        return Payment::query()
            ->whereBetween('paid_at', [$from, $to])
            ->selectRaw('method')
            ->selectRaw("SUM(CASE WHEN type = 'charge' THEN amount_cents ELSE -amount_cents END) as net_cents")
            ->groupBy('method')
            ->pluck('net_cents', 'method')
            ->map(fn ($cents) => (int) $cents)
            ->all();
    }
}
