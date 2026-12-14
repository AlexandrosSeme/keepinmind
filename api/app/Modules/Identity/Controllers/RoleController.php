<?php

declare(strict_types=1);

namespace App\Modules\Identity\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Identity\Requests\UpdateRolePermissionsRequest;
use App\Modules\Identity\Resources\RoleResource;
use App\Modules\Identity\Services\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roles,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return RoleResource::collection($this->roles->list());
    }

    public function updatePermissions(UpdateRolePermissionsRequest $request, int $roleId): JsonResponse
    {
        $role = $this->roles->updatePermissions($roleId, $request->array('permissions'));

        return $this->ok(new RoleResource($role));
    }
}
