<?php

declare(strict_types=1);

namespace App\Modules\Staff\Repositories\Contracts;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Staff\Models\StaffMember;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface StaffMemberRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator;

    public function findById(int $id): ?StaffMember;

    /**
     * @return Collection<int, StaffMember>
     */
    public function activeByPosition(string $position): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): StaffMember;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(StaffMember $staffMember, array $attributes): StaffMember;

    public function softDelete(StaffMember $staffMember): void;
}
