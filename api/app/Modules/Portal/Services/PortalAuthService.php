<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Core\Audit\Services\AuditTrail;
use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Repositories\Contracts\MemberRepositoryContract;
use App\Modules\Portal\Exceptions\PortalLoginException;
use App\Modules\Portal\Models\PortalDevice;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

/**
 * Member-portal authentication. Two sign-in surfaces, individually enabled
 * from the admin settings (`portal.auth_methods`):
 *
 *   - phone-only login — "the phone number registered at the gym" (mirrors
 *     melos.gr's Πύλη μέλους);
 *   - email + password login — for members the gym has given credentials to.
 *
 * Both issue short-lived Sanctum tokens with the [portal] ability; staff
 * tokens never carry that ability and are rejected by the portal middleware.
 * Every login also registers (upserts) the calling device so the gym can see
 * which devices a membership is used from, including one device shared by
 * two different memberships.
 */
final class PortalAuthService
{
    public function __construct(
        private readonly MemberRepositoryContract $members,
        private readonly SettingsService $settings,
        private readonly PortalOtpService $otp,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * Enabled sign-in methods, e.g. ['phone' => true, 'email' => false].
     *
     * @return array{phone: bool, email: bool}
     */
    public function allowedMethods(): array
    {
        $configured = (string) $this->settings->get('portal.auth_methods');

        return [
            'phone' => in_array($configured, ['phone', 'both'], true),
            'email' => in_array($configured, ['email', 'both'], true),
        ];
    }

    /**
     * Opens a portal session for a member who just signed up at the door.
     * Skips the SMS check: walk-in signup does not send a message.
     *
     * @return array{member: Member, user: User, token: string, expires_at: ?string, token_model: \Laravel\Sanctum\PersonalAccessToken}
     *
     * @throws PortalLoginException
     */
    public function startSession(Member $member): array
    {
        return $this->issueForMember($member, 'member-portal-phone');
    }

    /**
     * @return array{member: Member, user: User, token: string, expires_at: ?string, token_model: \Laravel\Sanctum\PersonalAccessToken}
     *
     * @throws PortalLoginException
     */
    public function login(string $phone): array
    {
        if (! $this->allowedMethods()['phone']) {
            throw PortalLoginException::phoneSignInDisabled();
        }

        // When SMS is configured, a bare phone number is no longer proof of
        // ownership — the member must verify the code sent to that number.
        if ($this->otp->otpRequired()) {
            throw PortalLoginException::otpRequired();
        }

        $member = $this->members->findByPhone($phone);

        if ($member === null || $member->user === null) {
            throw PortalLoginException::unknownPhone();
        }

        return $this->issueForMember($member, 'member-portal-phone');
    }

    /**
     * Phone sign-in after the SMS code has been verified.
     *
     * @return array{member: Member, user: User, token: string, expires_at: ?string, token_model: \Laravel\Sanctum\PersonalAccessToken}
     *
     * @throws PortalLoginException
     * @throws \App\Modules\Portal\Exceptions\PortalOtpException
     */
    public function loginWithOtp(string $phone, string $code): array
    {
        if (! $this->allowedMethods()['phone']) {
            throw PortalLoginException::phoneSignInDisabled();
        }

        $result = $this->otp->verify($phone, $code);

        return $this->issueForMember($result['member'], 'member-portal-otp');
    }

    /**
     * @return array{member: Member, user: User, token: string, expires_at: ?string, token_model: \Laravel\Sanctum\PersonalAccessToken}
     *
     * @throws PortalLoginException
     */
    public function loginWithEmail(string $email, string $password): array
    {
        if (! $this->allowedMethods()['email']) {
            throw PortalLoginException::emailSignInDisabled();
        }

        $user = User::query()
            ->with('member')
            ->whereNotNull('password')
            ->whereHas('role', fn ($query) => $query->where('slug', Role::MEMBER))
            ->whereRaw('lower(email) = lower(?)', [$email])
            ->first();

        // A corrupted or legacy (non-bcrypt) hash must read as "invalid
        // credentials", never as a 500 from the hasher.
        $passwordValid = false;
        if ($user !== null) {
            try {
                $passwordValid = Hash::check($password, (string) $user->password);
            } catch (\Exception) {
                $passwordValid = false;
            }
        }

        if (! $passwordValid || $user->member === null) {
            throw PortalLoginException::invalidEmailCredentials();
        }

        return $this->issueForMember($user->member, 'member-portal-email');
    }

    /**
     * Registers (upserts) the device that called the login: the client
     * sends a persistent device UUID, the server derives platform/browser
     * from the user agent and binds the freshly issued token id so other
     * devices can later be signed out remotely.
     */
    public function registerDevice(Member $member, ?string $deviceId, Request $request, ?int $tokenId = null): ?PortalDevice
    {
        $deviceId = trim((string) $deviceId);

        if ($deviceId === '' || strlen($deviceId) > 64) {
            return null;
        }

        [$platform, $browser] = self::parseUserAgent((string) $request->userAgent());
        $tokenId ??= $member->user?->currentAccessToken()?->id;

        return PortalDevice::query()->updateOrCreate(
            ['member_id' => $member->id, 'device_uuid' => $deviceId],
            [
                'platform' => $platform,
                'browser' => $browser,
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'token_id' => $tokenId,
                'last_used_at' => now(),
            ],
        );
    }

    /**
     * The member's account state, used by the portal to decide whether to
     * prompt for an email/password (the preferred credentials) or to keep
     * relying on the verified phone number.
     *
     * @return array{email: ?string, phone: ?string, has_password: bool, email_verified: bool, phone_verified: bool}
     */
    public function accountState(Member $member): array
    {
        $user = $member->user;

        return [
            'email' => $user?->email,
            'phone' => $user?->phone,
            'has_password' => $user?->password !== null,
            'email_verified' => $user?->email_verified_at !== null,
            'phone_verified' => $user?->phone_verified_at !== null,
        ];
    }

    /**
     * Lets a signed-in member add or change the email + password that unlock
     * email sign-in, password reset and email notifications. The phone number
     * itself is changed at reception — it is the membership identity.
     *
     * @param  array{email?: ?string, password?: ?string, current_password?: ?string}  $data
     *
     * @throws DomainRuleViolationException
     */
    public function updateCredentials(Member $member, array $data): void
    {
        $user = $member->user;

        if ($user === null) {
            throw DomainRuleViolationException::because('This membership has no sign-in account.');
        }

        if (array_key_exists('email', $data)) {
            $email = $data['email'] !== null ? mb_strtolower(trim((string) $data['email'])) : null;
            $email = $email === '' ? null : $email;

            if ($email !== null && $email !== $user->email) {
                $taken = User::query()
                    ->whereRaw('lower(email) = ?', [$email])
                    ->whereKeyNot($user->id)
                    ->exists();

                if ($taken) {
                    throw DomainRuleViolationException::because('This email address is already used by another account.');
                }
            }

            if ($email !== $user->email) {
                $user->email = $email;
                $user->email_verified_at = null;
            }
        }

        if (filled($data['password'] ?? null)) {
            if ($user->password !== null) {
                $current = (string) ($data['current_password'] ?? '');

                if ($current === '' || ! Hash::check($current, (string) $user->password)) {
                    throw DomainRuleViolationException::because('The current password is incorrect.');
                }
            }

            $user->password = (string) $data['password'];
        }

        $user->save();

        if (filled($data['password'] ?? null)) {
            // Changing the password revokes every other portal session.
            $currentTokenId = $user->currentAccessToken()?->id;
            $user->tokens()
                ->when($currentTokenId !== null, fn ($tokens) => $tokens->whereKeyNot($currentTokenId))
                ->delete();
        }

        $this->audit->record(
            'portal.credentials_changed',
            Member::class,
            (int) $member->id,
            ['email' => $data['email'] ?? null, 'password_changed' => filled($data['password'] ?? null)],
        );
    }

    /**
     * Portal password reset. Only member accounts are eligible; the response
     * is intentionally identical whether or not the address exists.
     */
    public function sendPasswordResetLink(string $email): string
    {
        $user = User::query()
            ->whereNotNull('email')
            ->whereRaw('lower(email) = lower(?)', [$email])
            ->whereHas('role', fn ($query) => $query->where('slug', Role::MEMBER))
            ->first();

        if ($user !== null) {
            Password::broker()->sendResetLink(['email' => $user->email]);
        }

        return 'If the email address belongs to a member, a reset link has been sent.';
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
            function (User $user, string $password): void {
                if (! $user->isMember()) {
                    throw DomainRuleViolationException::because('This password reset link is invalid or has expired.');
                }

                $user->forceFill(['password' => $password])->save();
                $user->tokens()->delete();

                $this->audit->record(
                    'portal.password_reset',
                    User::class,
                    (int) $user->id,
                    [],
                    request(),
                );
            },
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw DomainRuleViolationException::because('This password reset link is invalid or has expired.');
        }
    }

    /**
     * @return array{member: Member, user: User, token: string, expires_at: ?string, token_model: \Laravel\Sanctum\PersonalAccessToken}
     *
     * @throws PortalLoginException
     */
    private function issueForMember(Member $member, string $tokenName): array
    {
        if ($member->status === MemberStatus::Blacklisted) {
            throw PortalLoginException::blacklisted();
        }

        $user = $member->user;

        if ($user === null) {
            throw PortalLoginException::unknownPhone();
        }

        if (! $user->is_active) {
            throw PortalLoginException::blacklisted();
        }

        $user->forceFill(['last_sign_in_at' => now()])->save();

        $expirationMinutes = config('sanctum.expiration');
        $expiresAt = $expirationMinutes !== null
            ? now()->addMinutes((int) $expirationMinutes)
            : now()->addDays(30);

        $newToken = $user->createToken($tokenName, ['portal'], $expiresAt);

        return [
            'member' => $member,
            'user' => $user,
            'token' => $newToken->plainTextToken,
            'expires_at' => $newToken->accessToken->expires_at?->toIso8601String(),
            'token_model' => $newToken->accessToken,
        ];
    }

    /**
     * Minimal user-agent sniffing — enough to name the device in the portal
     * ("iPhone · Safari") without pulling a parser package.
     *
     * @return array{0: ?string, 1: ?string} [platform, browser]
     */
    public static function parseUserAgent(string $userAgent): array
    {
        if ($userAgent === '') {
            return [null, null];
        }

        $platform = match (true) {
            (bool) preg_match('/Windows/i', $userAgent) => 'Windows',
            (bool) preg_match('/iPhone|iPad|iPod/i', $userAgent) => 'iOS',
            (bool) preg_match('/Android/i', $userAgent) => 'Android',
            (bool) preg_match('/Mac OS X|Macintosh/i', $userAgent) => 'macOS',
            (bool) preg_match('/CrOS/i', $userAgent) => 'ChromeOS',
            (bool) preg_match('/Linux/i', $userAgent) => 'Linux',
            default => null,
        };

        $browser = match (true) {
            (bool) preg_match('/Edg(e|A|iOS)?\//i', $userAgent) => 'Edge',
            (bool) preg_match('/OPR\/|Opera/i', $userAgent) => 'Opera',
            (bool) preg_match('/SamsungBrowser/i', $userAgent) => 'Samsung Internet',
            (bool) preg_match('/Firefox|FxiOS/i', $userAgent) => 'Firefox',
            (bool) preg_match('/CriOS/i', $userAgent) => 'Chrome',
            (bool) preg_match('/Chrome/i', $userAgent) => 'Chrome',
            (bool) preg_match('/Safari/i', $userAgent) => 'Safari',
            default => null,
        };

        return [$platform, $browser];
    }

    public function logout(User $user): void
    {
        $currentToken = $user->currentAccessToken();

        if ($currentToken !== null) {
            $currentToken->delete();
        }
    }
}
