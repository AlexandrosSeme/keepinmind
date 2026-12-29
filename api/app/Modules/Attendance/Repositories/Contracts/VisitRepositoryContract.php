<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Repositories\Contracts;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Attendance\Models\Visit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface VisitRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator;

    public function findById(int $id): ?Visit;

    public function openVisitForMember(int $memberId): ?Visit;

    /** Closes every still-open visit for the member, used when a stale stay ends. */
    public function closeOpenVisitsForMember(int $memberId): void;

    /**
     * @return Collection<int, Visit>
     */
    public function openVisits(): Collection;

    public function countOpenVisits(): int;

    /**
     * @return array<int, array{date: string, visits: int}>
     */
    public function visitsPerDay(string $from, string $to): array;

    /**
     * @return array<int, array{hour: int, visits: int}>
     */
    public function visitsPerHour(string $from, string $to): array;

    /**
     * @return array<int, array{member_id: int, full_name: string, visits: int}>
     */
    public function topMembers(string $from, string $to, int $limit = 10): array;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Visit;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Visit $visit, array $attributes): Visit;
}
