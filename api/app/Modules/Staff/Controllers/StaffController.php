<?php

declare(strict_types=1);

namespace App\Modules\Staff\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Staff\Models\StaffMember;
use App\Modules\Staff\Requests\StoreStaffMemberRequest;
use App\Modules\Staff\Requests\UpdateStaffMemberRequest;
use App\Modules\Staff\Resources\StaffMemberResource;
use App\Modules\Staff\Services\StaffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StaffController extends Controller
{
    public function __construct(
        private readonly StaffService $staff,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $params = QueryParameters::fromRequest($request, 'created_at', ['position', 'status']);

        return StaffMemberResource::collection($this->staff->paginate($params));
    }

    public function store(StoreStaffMemberRequest $request): JsonResponse
    {
        $staffMember = $this->staff->create($request->validated());

        return $this->created(new StaffMemberResource($staffMember->loadMissing('user')));
    }

    public function show(StaffMember $staff_member): JsonResponse
    {
        return $this->ok(new StaffMemberResource($staff_member->loadMissing('user')));
    }

    public function update(UpdateStaffMemberRequest $request, StaffMember $staff_member): JsonResponse
    {
        $staffMember = $this->staff->update($staff_member, $request->validated());

        return $this->ok(new StaffMemberResource($staffMember->loadMissing('user')));
    }

    public function destroy(Request $request, StaffMember $staff_member): JsonResponse
    {
        $this->staff->delete($staff_member);

        return $this->noContent();
    }
}
