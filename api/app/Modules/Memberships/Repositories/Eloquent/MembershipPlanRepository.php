<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Repositories\Eloquent;

use App\Modules\Memberships\Models\MembershipPlan;
use App\Modules\Memberships\Repositories\Contracts\MembershipPlanRepositoryContract;
use Illuminate\Support\Collection;

class MembershipPlanRepository implements MembershipPlanRepositoryContract
{
    public function all(bool $onlyActive = true): Collection
    {
        return MembershipPlan::query()
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function findById(int $id): ?MembershipPlan
    {
        return MembershipPlan::query()->find($id);
    }

    public function create(array $attributes): MembershipPlan
    {
        return MembershipPlan::query()->create($attributes);
    }

    public function update(MembershipPlan $plan, array $attributes): MembershipPlan
    {
        $plan->fill($attributes)->save();

        return $plan->refresh();
    }
}
