<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Repositories\Contracts;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Models\MembershipPlan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MembershipRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator;

    public function findById(int $id): ?Membership;

    /**
     * @return Collection<int, Membership>
     */
    public function expiringBetween(string $from, string $to, int $limit = 20): Collection;

    public function liveForMember(int $memberId, int $graceDays = 0): ?Membership;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Membership;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Membership $membership, array $attributes): Membership;

    /**
     * Bulk transition of live memberships whose end date has passed.
     *
     * @return array<int, array{membership: Membership, previous_status: string}>
     */
    public function markExpiredUpTo(string $date): array;
}
