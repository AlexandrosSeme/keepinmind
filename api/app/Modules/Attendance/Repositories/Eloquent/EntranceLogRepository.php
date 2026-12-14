<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Repositories\Eloquent;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Attendance\Models\EntranceLog;
use App\Modules\Attendance\Repositories\Contracts\EntranceLogRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EntranceLogRepository implements EntranceLogRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return EntranceLog::query()
            ->with(['member.user', 'membership'])
            ->when($params->search !== null, function ($query) use ($params) {
                $term = '%'.$params->search.'%';
                $query->where(function ($query) use ($term): void {
                    $query->where('member_name', 'like', $term)
                        ->orWhere('member_phone', 'like', $term);
                });
            })
            ->when(isset($params->filters['member_id']), fn ($query) => $query->where('member_id', (int) $params->filters['member_id']))
            ->when(isset($params->filters['validation_status']), fn ($query) => $query->where('validation_status', $params->filters['validation_status']))
            ->when(isset($params->filters['entrance_type']), fn ($query) => $query->where('entrance_type', $params->filters['entrance_type']))
            ->when(isset($params->filters['from']), fn ($query) => $query->whereDate('created_at', '>=', substr($params->filters['from'], 0, 10)))
            ->when(isset($params->filters['to']), fn ($query) => $query->whereDate('created_at', '<=', substr($params->filters['to'], 0, 10)))
            ->orderBy($this->sortColumn($params->sort), $params->direction)
            ->paginate($params->perPage, page: $params->page);
    }

    public function create(array $attributes): EntranceLog
    {
        return EntranceLog::query()->create($attributes);
    }

    /**
     * The staff UI calls the created_at column `timestamp`. Anything else
     * falls back to created_at so a bad sort cannot 500 the live feed.
     */
    private function sortColumn(string $sort): string
    {
        return match ($sort) {
            'member_name', 'validation_status', 'entrance_type' => $sort,
            default => 'created_at',
        };
    }
}
