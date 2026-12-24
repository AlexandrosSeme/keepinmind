<?php

declare(strict_types=1);

namespace App\Modules\Finance\Repositories\Eloquent;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Finance\Models\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Repositories\Contracts\InvoiceRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InvoiceRepository implements InvoiceRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return Invoice::query()
            ->with(['member.user', 'items'])
            ->when($params->search !== null, function ($query) use ($params) {
                $term = '%'.$params->search.'%';
                $query->where(fn ($q) => $q
                    ->where('number', 'like', $term)
                    ->orWhereHas('member', fn ($m) => $m
                        ->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('code', 'like', $term)));
            })
            ->when(isset($params->filters['status']), fn ($query) => $query->where('status', $params->filters['status']))
            ->when(isset($params->filters['member_id']), fn ($query) => $query->where('member_id', (int) $params->filters['member_id']))
            ->when(isset($params->filters['from']), fn ($query) => $query->whereDate('issue_date', '>=', $params->filters['from']))
            ->when(isset($params->filters['to']), fn ($query) => $query->whereDate('issue_date', '<=', $params->filters['to']))
            ->when(isset($params->filters['open']) && $params->filters['open'] === '1', function ($query) {
                $query->whereIn('status', InvoiceStatus::openStatuses());
            })
            ->orderBy($params->sort, $params->direction)
            ->paginate($params->perPage, page: $params->page);
    }

    public function findById(int $id): ?Invoice
    {
        return Invoice::query()->with(['member.user', 'items.membership.plan'])->find($id);
    }

    public function openForMember(int $memberId): Collection
    {
        return Invoice::query()
            ->where('member_id', $memberId)
            ->whereIn('status', InvoiceStatus::openStatuses())
            ->whereColumn('paid_cents', '<', 'total_cents')
            ->orderBy('due_date')
            ->get();
    }

    public function openDebts(?int $limit = null, ?int $memberId = null): Collection
    {
        return Invoice::query()
            ->with('member.user')
            ->whereIn('status', InvoiceStatus::openStatuses())
            ->whereColumn('paid_cents', '<', 'total_cents')
            ->when($memberId !== null, fn ($query) => $query->where('member_id', $memberId))
            ->orderBy('due_date')
            ->when($limit !== null, fn ($query) => $query->limit($limit))
            ->get();
    }

    public function debtSummary(): array
    {
        $open = Invoice::query()
            ->whereIn('status', InvoiceStatus::openStatuses())
            ->whereColumn('paid_cents', '<', 'total_cents');

        return [
            'count' => (clone $open)->count(),
            'open_cents' => (clone $open)->sum(DB::raw('total_cents - paid_cents')),
            'overdue_cents' => (clone $open)
                ->whereDate('due_date', '<', now()->toDateString())
                ->sum(DB::raw('total_cents - paid_cents')),
            'members' => (clone $open)->distinct('member_id')->count('member_id'),
        ];
    }

    public function nextNumber(): string
    {
        $year = now()->format('Y');
        $last = Invoice::query()
            ->where('number', 'like', 'INV-'.$year.'-%')
            ->lockForUpdate()
            ->max('number');

        $sequence = $last !== null ? (int) substr((string) $last, -4) + 1 : 1;

        return sprintf('INV-%s-%04d', $year, $sequence);
    }

    public function create(array $attributes): Invoice
    {
        return DB::transaction(function () use ($attributes) {
            return Invoice::query()->create($attributes);
        });
    }

    public function update(Invoice $invoice, array $attributes): Invoice
    {
        $invoice->fill($attributes)->save();

        return $invoice->refresh();
    }

    public function markOverdue(): array
    {
        $overdue = [];

        DB::transaction(function () use (&$overdue): void {
            Invoice::query()
                ->whereIn('status', [InvoiceStatus::Issued->value, InvoiceStatus::PartiallyPaid->value])
                ->whereColumn('paid_cents', '<', 'total_cents')
                ->whereDate('due_date', '<', now()->toDateString())
                ->get()
                ->each(function (Invoice $invoice) use (&$overdue) {
                    $invoice->forceFill(['status' => InvoiceStatus::Overdue->value])->save();
                    $overdue[] = $invoice;
                });
        });

        return $overdue;
    }
}
