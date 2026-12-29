<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Repositories\Eloquent;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Attendance\Models\Visit;
use App\Modules\Attendance\Repositories\Contracts\VisitRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VisitRepository implements VisitRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return Visit::query()
            ->with(['member.user'])
            ->when($params->search !== null, function ($query) use ($params) {
                $term = '%'.$params->search.'%';
                $query->whereHas('member', fn ($m) => $m
                    ->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('code', 'like', $term));
            })
            ->when(isset($params->filters['member_id']), fn ($query) => $query->where('member_id', (int) $params->filters['member_id']))
            ->when(isset($params->filters['open']) && $params->filters['open'] === '1', fn ($query) => $query->whereNull('checked_out_at'))
            ->when(isset($params->filters['from']), fn ($query) => $query->whereDate('checked_in_at', '>=', $params->filters['from']))
            ->when(isset($params->filters['to']), fn ($query) => $query->whereDate('checked_in_at', '<=', $params->filters['to']))
            ->orderBy($params->sort, $params->direction)
            ->paginate($params->perPage, page: $params->page);
    }

    public function findById(int $id): ?Visit
    {
        return Visit::query()->with('member.user')->find($id);
    }

    public function openVisitForMember(int $memberId): ?Visit
    {
        return Visit::query()
            ->where('member_id', $memberId)
            ->whereNull('checked_out_at')
            ->orderByDesc('checked_in_at')
            ->first();
    }

    public function closeOpenVisitsForMember(int $memberId): void
    {
        Visit::query()
            ->where('member_id', $memberId)
            ->whereNull('checked_out_at')
            ->update(['checked_out_at' => now()->toDateTimeString()]);
    }

    public function openVisits(): Collection
    {
        return Visit::query()->with('member.user')->whereNull('checked_out_at')->orderBy('checked_in_at')->get();
    }

    /**
     * Members currently inside: open visits checked in within the last 12h
     * (stale open visits from earlier days are excluded from capacity).
     */
    public function countOpenVisits(): int
    {
        return (int) Visit::query()
            ->whereNull('checked_out_at')
            ->where('checked_in_at', '>=', now()->subHours(12))
            ->count();
    }

    public function visitsPerDay(string $from, string $to): array
    {
        $dateExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "date(checked_in_at)"
            : 'DATE(checked_in_at)';

        $rows = Visit::query()
            ->whereBetween('checked_in_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw($dateExpression.' as date')
            ->selectRaw('COUNT(*) as visits')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return $rows->map(fn ($row) => ['date' => (string) $row->date, 'visits' => (int) $row->visits])->all();
    }

    public function visitsPerHour(string $from, string $to): array
    {
        $hourExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%H', checked_in_at) AS INTEGER)"
            : 'HOUR(checked_in_at)';

        $rows = Visit::query()
            ->whereBetween('checked_in_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw($hourExpression.' as hour')
            ->selectRaw('COUNT(*) as visits')
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();

        return $rows->map(fn ($row) => ['hour' => (int) $row->hour, 'visits' => (int) $row->visits])->all();
    }

    public function topMembers(string $from, string $to, int $limit = 10): array
    {
        $rows = Visit::query()
            ->whereBetween('checked_in_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->join('members', 'members.id', '=', 'visits.member_id')
            ->selectRaw('visits.member_id')
            ->selectRaw('members.first_name as first_name')
            ->selectRaw('members.last_name as last_name')
            ->selectRaw('COUNT(*) as visits')
            ->groupBy('visits.member_id', 'members.first_name', 'members.last_name')
            ->orderByDesc('visits')
            ->limit($limit)
            ->get();

        return $rows->map(fn ($row) => [
            'member_id' => (int) $row->member_id,
            'full_name' => $row->first_name.' '.$row->last_name,
            'visits' => (int) $row->visits,
        ])->all();
    }

    public function create(array $attributes): Visit
    {
        return DB::transaction(function () use ($attributes) {
            return Visit::query()->create($attributes);
        });
    }

    public function update(Visit $visit, array $attributes): Visit
    {
        $visit->fill($attributes)->save();

        return $visit->refresh();
    }
}
