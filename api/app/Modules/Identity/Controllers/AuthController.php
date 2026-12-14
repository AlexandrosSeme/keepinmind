<?php

declare(strict_types=1);

namespace App\Modules\Identity\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Identity\Requests\LoginRequest;
use App\Modules\Identity\Requests\ResetPasswordRequest;
use App\Modules\Identity\Requests\UpdatePasswordRequest;
use App\Modules\Identity\Resources\AuthTokenResource;
use App\Modules\Identity\Resources\UserResource;
use App\Modules\Identity\Services\AuthenticationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthenticationService $authentication,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authentication->login(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->string('device_name')->toString(),
        );

        return $this->ok(new AuthTokenResource($result));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authentication->logout($request->user());

        return $this->message('Logged out successfully.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing(['role.permissions', 'staffMember', 'member']);

        return $this->ok(new UserResource($user));
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $this->authentication->changePassword(
            $request->user(),
            $request->string('current_password')->toString(),
            $request->string('password')->toString(),
        );

        return $this->message('Password updated successfully.');
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $message = $this->authentication->sendResetLink($data['email']);

        return $this->message($message);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->authentication->resetPassword(
            $request->string('email')->toString(),
            $request->string('token')->toString(),
            $request->string('password')->toString(),
        );

        return $this->message('Password has been reset successfully.');
    }
}
