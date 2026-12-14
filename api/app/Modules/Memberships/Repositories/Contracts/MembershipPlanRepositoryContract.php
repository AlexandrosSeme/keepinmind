<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Repositories\Contracts;

use App\Modules\Memberships\Models\MembershipPlan;
use Illuminate\Support\Collection;

interface MembershipPlanRepositoryContract
{
    /**
     * @return Collection<int, MembershipPlan>
     */
    public function all(bool $onlyActive = true): Collection;

    public function findById(int $id): ?MembershipPlan;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): MembershipPlan;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(MembershipPlan $plan, array $attributes): MembershipPlan;
}
