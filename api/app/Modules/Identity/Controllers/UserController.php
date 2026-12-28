<?php

declare(strict_types=1);

namespace App\Modules\Identity\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Identity\DTOs\NewUserData;
use App\Modules\Identity\DTOs\UpdateUserData;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Requests\StoreUserRequest;
use App\Modules\Identity\Requests\UpdateUserRequest;
use App\Modules\Identity\Resources\UserResource;
use App\Modules\Identity\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $users,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $params = QueryParameters::fromRequest($request, 'created_at', ['role', 'status']);

        return UserResource::collection($this->users->paginate($params));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->users->create(NewUserData::fromArray($request->validated()));

        return $this->created(new UserResource($user->loadMissing(['role', 'staffMember'])));
    }

    public function show(User $user): JsonResponse
    {
        return $this->ok(new UserResource($user->loadMissing(['role.permissions', 'staffMember', 'member'])));
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $updated = $this->users->update(
            $user,
            UpdateUserData::fromArray($request->validated()),
            $request->user(),
        );

        return $this->ok(new UserResource($updated->loadMissing(['role', 'staffMember'])));
    }

    public function destroy(Request $request, User $user): Response|JsonResponse
    {
        $this->users->delete($user, $request->user());

        return response()->noContent();
    }
}
