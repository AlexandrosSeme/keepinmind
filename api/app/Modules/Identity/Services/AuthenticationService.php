<?php

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Modules\Identity\DTOs\AuthTokenResult;
use App\Modules\Identity\Exceptions\InvalidCredentialsException;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Repositories\Contracts\UserRepositoryContract;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\PersonalAccessToken;

class AuthenticationService
{
    public function __construct(
        private readonly UserRepositoryContract $users,
        private readonly Hasher $hasher,
    ) {}

    /**
     * @throws InvalidCredentialsException
     * @throws DomainRuleViolationException
     */
    public function login(string $email, string $password, string $deviceName): AuthTokenResult
    {
        $user = $this->users->findByEmail($email);

        if ($user === null || ! $this->hasher->check($password, $user->password)) {
            throw new InvalidCredentialsException();
        }

        // Members authenticate through the member portal, never the staff API.
        if ($user->role?->slug === Role::MEMBER) {
            throw new InvalidCredentialsException();
        }

        if (! $user->is_active) {
            throw DomainRuleViolationException::because('This account has been deactivated. Contact an administrator.');
        }

        $expirationMinutes = config('sanctum.expiration');
        $expiresAt = $expirationMinutes !== null
            ? now()->addMinutes((int) $expirationMinutes)
            : null;

        $user->forceFill(['last_sign_in_at' => now()])->save();

        $token = $user->createToken($deviceName, ['*'], $expiresAt);
        $expiresAtDate = $token->accessToken->expires_at;

        return new AuthTokenResult(
            user: $user,
            token: $token->plainTextToken,
            expiresAt: $expiresAtDate?->toIso8601String(),
        );
    }

    /**
     * Revokes only the token used for the current request.
     */
    public function logout(User $user): void
    {
        $currentToken = $user->currentAccessToken();

        if ($currentToken instanceof PersonalAccessToken) {
            $currentToken->delete();
        }
    }

    /**
     * @throws DomainRuleViolationException
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! $this->hasher->check($currentPassword, $user->password)) {
            throw DomainRuleViolationException::because('The current password is incorrect.');
        }

        $user->forceFill(['password' => $newPassword])->save();

        // Invalidate every other session; keep the token that performed the change.
        $user->tokens()
            ->whereKeyNot($user->currentAccessToken()?->id ?? 0)
            ->delete();
    }

    /**
     * Sends the reset email. Always returns the same generic response so the
     * endpoint cannot be used to enumerate registered addresses.
     */
    public function sendResetLink(string $email): string
    {
        Password::broker()->sendResetLink(['email' => $email]);

        return 'If the email address exists, a reset link has been sent.';
    }

    /**
     * @throws DomainRuleViolationException
     */
    public function resetPassword(string $email, string $token, string $password): void
    {
        $status = Password::broker()->reset(
            [
                'email' => $email,
                'token' => $token,
                'password' => $password,
            ],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password])->save();
                $user->tokens()->delete();
            },
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw DomainRuleViolationException::because('This password reset link is invalid or has expired.');
        }
    }
}
