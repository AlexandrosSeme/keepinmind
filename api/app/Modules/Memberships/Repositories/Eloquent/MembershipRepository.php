<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Repositories\Eloquent;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Memberships\Models\Enums\MembershipStatus;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Repositories\Contracts\MembershipRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MembershipRepository implements MembershipRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return Membership::query()
            ->with(['member.user', 'plan'])
            ->when($params->search !== null, function ($query) use ($params) {
                $term = '%'.$params->search.'%';
                $query->whereHas('member', fn ($q) => $q
                    ->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('code', 'like', $term));
            })
            ->when(isset($params->filters['status']), fn ($query) => $query->where('status', $params->filters['status']))
            ->when(isset($params->filters['member_id']), fn ($query) => $query->where('member_id', (int) $params->filters['member_id']))
            ->when(isset($params->filters['plan_id']), fn ($query) => $query->where('plan_id', (int) $params->filters['plan_id']))
            ->when(isset($params->filters['to']) && isset($params->filters['from']), function ($query) use ($params) {
                $query->whereBetween('ends_at', [$params->filters['from'], $params->filters['to']]);
            })
            ->orderBy($params->sort, $params->direction)
            ->paginate($params->perPage, page: $params->page);
    }

    public function findById(int $id): ?Membership
    {
        return Membership::query()->with(['member.user', 'plan'])->find($id);
    }

    public function expiringBetween(string $from, string $to, int $limit = 20): Collection
    {
        return Membership::query()
            ->with(['member.user', 'plan'])
            ->whereIn('status', [MembershipStatus::Active->value, MembershipStatus::Frozen->value])
            ->whereBetween('ends_at', [$from, $to])
            ->orderBy('ends_at')
            ->limit($limit)
            ->get();
    }

    /**
     * The newest not-cancelled membership that has not yet ended (optionally
     * including memberships within the attendance grace window).
     */
    public function liveForMember(int $memberId, int $graceDays = 0): ?Membership
    {
        $cutOff = \Carbon\CarbonImmutable::today()->subDays($graceDays)->toDateString();

        return Membership::query()
            ->whereIn('status', [MembershipStatus::Pending->value, MembershipStatus::Active->value, MembershipStatus::Frozen->value])
            ->whereDate('ends_at', '>=', $cutOff)
            ->where('member_id', $memberId)
            ->orderByDesc('ends_at')
            ->first();
    }

    public function create(array $attributes): Membership
    {
        return DB::transaction(function () use ($attributes) {
            return Membership::query()->create($attributes);
        });
    }

    public function update(Membership $membership, array $attributes): Membership
    {
        $membership->fill($attributes)->save();

        return $membership->refresh();
    }

    public function markExpiredUpTo(string $date): array
    {
        $expired = [];

        DB::transaction(function () use ($date, &$expired) {
            Membership::query()
                ->whereIn('status', [MembershipStatus::Active->value, MembershipStatus::Frozen->value])
                ->whereDate('ends_at', '<', $date)
                ->with(['member.user', 'plan'])
                ->get()
                ->each(function (Membership $membership) use (&$expired) {
                    $previous = $membership->status->value;
                    $membership->forceFill(['status' => MembershipStatus::Expired->value])->save();
                    $expired[] = ['membership' => $membership, 'previous_status' => $previous];
                });
        });

        return $expired;
    }
}
