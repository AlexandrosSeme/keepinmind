<?php

declare(strict_types=1);

namespace App\Modules\Staff\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Staff\Models\StaffMember;
use App\Modules\Staff\Repositories\Contracts\StaffMemberRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class StaffService
{
    public function __construct(
        private readonly StaffMemberRepositoryContract $staff,
    ) {}

    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return $this->staff->paginate($params);
    }

    public function findById(int $id): StaffMember
    {
        $member = $this->staff->findById($id);

        if ($member === null) {
            throw DomainRuleViolationException::because('Staff member not found.');
        }

        return $member;
    }

    /**
     * @return Collection<int, StaffMember>
     */
    public function activeTrainers(): Collection
    {
        return $this->staff->activeByPosition('trainer');
    }

    /**
     * @param  array<string, mixed>  $data  validated request data
     */
    public function create(array $data): StaffMember
    {
        return $this->staff->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(StaffMember $staffMember, array $data): StaffMember
    {
        return $this->staff->update($staffMember, $data);
    }

    public function delete(StaffMember $staffMember): void
    {
        if ($staffMember->sessions()->whereDate('starts_at', '>=', today())->exists()) {
            throw DomainRuleViolationException::because('This staff member still has upcoming scheduled sessions. Reassign or cancel them first.');
        }

        $this->staff->softDelete($staffMember);
    }
}
