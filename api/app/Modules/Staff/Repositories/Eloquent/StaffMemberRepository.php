<?php

declare(strict_types=1);

namespace App\Modules\Staff\Repositories\Eloquent;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Staff\Models\StaffMember;
use App\Modules\Staff\Repositories\Contracts\StaffMemberRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class StaffMemberRepository implements StaffMemberRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return StaffMember::query()
            ->with('user')
            ->when($params->search !== null, function ($query) use ($params) {
                $term = '%'.$params->search.'%';
                $query->where(fn ($q) => $q
                    ->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('specialty', 'like', $term));
            })
            ->when(isset($params->filters['position']), fn ($query) => $query->where('position', $params->filters['position']))
            ->when(isset($params->filters['status']), function ($query) use ($params) {
                $query->where('is_active', $params->filters['status'] === 'active');
            })
            ->orderBy($params->sort, $params->direction)
            ->paginate($params->perPage, page: $params->page);
    }

    public function findById(int $id): ?StaffMember
    {
        return StaffMember::query()->with('user')->find($id);
    }

    public function activeByPosition(string $position): Collection
    {
        return StaffMember::query()
            ->where('position', $position)
            ->where('is_active', true)
            ->orderBy('first_name')
            ->get();
    }

    public function create(array $attributes): StaffMember
    {
        return StaffMember::query()->create($attributes);
    }

    public function update(StaffMember $staffMember, array $attributes): StaffMember
    {
        $staffMember->fill($attributes)->save();

        return $staffMember->refresh();
    }

    public function softDelete(StaffMember $staffMember): void
    {
        $staffMember->delete();
    }
}
