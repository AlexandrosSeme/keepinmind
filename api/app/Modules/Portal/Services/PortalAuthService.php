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
use App\Modules\Portal\Exceptions\PortalPinException;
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
 *   - phone + 4-digit PIN login, bound to a persistent device id;
 *   - email + password login — for members the gym has given credentials to.
 *
 * Both issue short-lived Sanctum tokens with the [portal] ability; staff
 * tokens never carry that ability and are rejected by the portal middleware.
 * Every login also registers (upserts) the calling device so the gym can see
 * which devices a membership is used from, including one device shared by
 * two different memberships. The first phone is trusted so the member can
 * show the live entry QR. A later phone stays pending until reception
 * approves it; the token is issued so the member can wait on that screen.
 */
final class PortalAuthService
{
    public const PIN_MAX_ATTEMPTS = 5;

    public const PIN_LOCK_MINUTES = 15;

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
    public function login(string $phone, string $pin): array
    {
        if (! $this->allowedMethods()['phone']) {
            throw PortalLoginException::phoneSignInDisabled();
        }

        // When SMS is configured, a bare phone number is no longer proof of
        // ownership — the member must verify the code sent to that number.
        if ($this->otp->otpRequired()) {
            throw PortalLoginException::otpRequired();
        }

        $member = $this->memberForPhone($phone);
        $this->assertPin($member, $pin);

        return $this->issueForMember($member, 'member-portal-phone');
    }

    /**
     * First-time PIN for a membership that does not have one yet. Issues a
     * portal session so the member continues straight into the app.
     *
     * @return array{member: Member, user: User, token: string, expires_at: ?string, token_model: \Laravel\Sanctum\PersonalAccessToken}
     *
     * @throws PortalLoginException
     * @throws PortalPinException
     */
    public function setupPin(string $phone, string $pin): array
    {
        if (! $this->allowedMethods()['phone']) {
            throw PortalLoginException::phoneSignInDisabled();
        }

        if ($this->otp->otpRequired()) {
            throw PortalLoginException::otpRequired();
        }

        $member = $this->memberForPhone($phone);
        $user = $member->user;

        if ($user === null) {
            throw PortalLoginException::unknownPhone();
        }

        if ($user->hasPortalPin()) {
            throw PortalPinException::alreadySet();
        }

        $this->storePin($user, $pin);

        return $this->issueForMember($member, 'member-portal-phone');
    }

    /**
     * Stores the PIN chosen during walk-in registration.
     *
     * @throws PortalPinException
     */
    public function assignPin(Member $member, string $pin): void
    {
        $user = $member->user;

        if ($user === null) {
            throw PortalLoginException::unknownPhone();
        }

        if ($user->hasPortalPin()) {
            throw PortalPinException::alreadySet();
        }

        $this->storePin($user, $pin);
    }

    /**
     * @throws PortalPinException
     * @throws DomainRuleViolationException
     */
    public function changePin(Member $member, string $currentPin, string $pin): void
    {
        $this->assertPin($member, $currentPin);
        $user = $member->user;

        if ($user === null) {
            throw PortalLoginException::unknownPhone();
        }

        $this->storePin($user, $pin);

        $this->audit->record(
            'portal.pin_changed',
            Member::class,
            (int) $member->id,
            [],
        );
    }

    /**
     * Reception reset: the member sets a new PIN on the next portal visit.
     * Existing portal sessions are revoked.
     */
    public function resetPin(Member $member): void
    {
        $user = $member->user;

        if ($user === null) {
            throw DomainRuleViolationException::because('This membership has no sign-in account.');
        }

        $user->forceFill([
            'portal_pin' => null,
            'portal_pin_attempts' => 0,
            'portal_pin_locked_until' => null,
        ])->save();

        $user->tokens()->delete();

        $this->audit->record(
            'member.portal_pin_reset',
            Member::class,
            (int) $member->id,
            [],
        );
    }

    /**
     * @return array{registered: bool, has_pin: bool}
     */
    public function phoneStatus(string $phone): array
    {
        $member = $this->members->findByPhone($phone);
        $member?->loadMissing('user');

        return [
            'registered' => $member !== null,
            'has_pin' => (bool) $member?->user?->hasPortalPin(),
        ];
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
     * and the best available model name, and binds the freshly issued
     * token id so other devices can later be signed out remotely.
     *
     * A phone that reception has already approved stays approved. A new
     * or previously rejected phone is stored as pending. The first phone
     * of the membership is then trusted immediately so the entry QR opens.
     */
    public function registerDevice(Member $member, ?string $deviceId, Request $request, ?int $tokenId = null): ?PortalDevice
    {
        $deviceId = trim((string) $deviceId);

        if ($deviceId === '' || strlen($deviceId) > 64) {
            return null;
        }

        $identity = PortalDeviceIdentity::fromRequest($request);
        $tokenId ??= $member->user?->currentAccessToken()?->id;

        $device = PortalDevice::query()->firstOrNew([
            'member_id' => $member->id,
            'device_uuid' => $deviceId,
        ]);

        $previouslyRejected = $device->exists && $device->status === PortalDevice::STATUS_REJECTED;

        $device->fill([
            'platform' => $identity['platform'],
            'browser' => $identity['browser'],
            'model' => $identity['model'],
            'label' => $identity['label'],
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'token_id' => $tokenId,
            'last_used_at' => now(),
        ]);

        if (! $device->exists || $previouslyRejected) {
            $device->status = PortalDevice::STATUS_PENDING;
            $device->approved_at = null;
            $device->approved_by = null;
        }

        $device->save();

        return $this->trustFirstDevice($device, $previouslyRejected);
    }

    /**
     * Trusts the oldest pending phone when the membership has no approved
     * phone yet. Extra phones, and a phone reception just rejected, stay
     * pending. Already-waiting first phones are unlocked on the next
     * portal request so the member does not have to sign in again.
     */
    public function trustFirstDevice(PortalDevice $device, bool $previouslyRejected = false): PortalDevice
    {
        if ($previouslyRejected || $device->status !== PortalDevice::STATUS_PENDING) {
            return $device;
        }

        $hasApproved = PortalDevice::query()
            ->where('member_id', $device->member_id)
            ->where('status', PortalDevice::STATUS_APPROVED)
            ->exists();

        if ($hasApproved) {
            return $device;
        }

        $oldestId = PortalDevice::query()
            ->where('member_id', $device->member_id)
            ->orderBy('id')
            ->value('id');

        if ((int) $oldestId !== (int) $device->id) {
            return $device;
        }

        $this->approveSignupDevice($device);

        return $device->refresh();
    }

    public function currentDevice(Member $member, ?int $tokenId): ?PortalDevice
    {
        if ($tokenId === null) {
            return null;
        }

        return PortalDevice::query()
            ->where('member_id', $member->id)
            ->where('token_id', $tokenId)
            ->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function devicePayload(?PortalDevice $device): ?array
    {
        if ($device === null) {
            return null;
        }

        return [
            'id' => $device->id,
            'status' => $device->status,
            'label' => $device->displayLabel(),
            'model' => $device->model,
            'platform' => $device->platform,
            'browser' => $device->browser,
            'device_uuid' => $device->device_uuid,
            'short_id' => $device->shortId(),
            'kind' => $this->deviceKind($device),
        ];
    }

    /**
     * A phone is "extra" when the member already has another approved phone.
     * The first phone of a membership is a different case from a later one.
     */
    public function deviceKind(PortalDevice $device): string
    {
        $hasApprovedOther = PortalDevice::query()
            ->where('member_id', $device->member_id)
            ->where('status', PortalDevice::STATUS_APPROVED)
            ->where('id', '!=', $device->id)
            ->exists();

        return $hasApprovedOther ? 'extra' : 'first';
    }

    /** The phone used for a first portal registration is trusted immediately. */
    public function approveSignupDevice(PortalDevice $device): void
    {
        $device->forceFill([
            'status' => PortalDevice::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => null,
        ])->save();
    }

    public function approveDevice(PortalDevice $device, int $staffUserId): void
    {
        $device->forceFill([
            'status' => PortalDevice::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => $staffUserId,
        ])->save();

        $this->audit->record(
            'portal.device_approved',
            Member::class,
            (int) $device->member_id,
            [
                'device_id' => $device->id,
                'label' => $device->displayLabel(),
                'short_id' => $device->shortId(),
            ],
        );
    }

    public function rejectDevice(PortalDevice $device): void
    {
        if ($device->token_id !== null) {
            $device->member?->user?->tokens()->where('id', $device->token_id)->delete();
        }

        $device->forceFill([
            'status' => PortalDevice::STATUS_REJECTED,
            'approved_at' => null,
            'approved_by' => null,
            'token_id' => null,
        ])->save();

        $this->audit->record(
            'portal.device_rejected',
            Member::class,
            (int) $device->member_id,
            [
                'device_id' => $device->id,
                'label' => $device->displayLabel(),
                'short_id' => $device->shortId(),
            ],
        );
    }

    /**
     * The member's account state, used by the portal to decide whether to
     * prompt for an email/password (the preferred credentials) or to keep
     * relying on the verified phone number.
     *
     * @return array{email: ?string, phone: ?string, has_password: bool, has_pin: bool, email_verified: bool, phone_verified: bool}
     */
    public function accountState(Member $member): array
    {
        $user = $member->user;

        return [
            'email' => $user?->email,
            'phone' => $user?->phone,
            'has_password' => $user?->password !== null,
            'has_pin' => (bool) $user?->hasPortalPin(),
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
     * @throws PortalLoginException
     */
    private function memberForPhone(string $phone): Member
    {
        $member = $this->members->findByPhone($phone);

        if ($member === null || $member->user === null) {
            throw PortalLoginException::unknownPhone();
        }

        $member->loadMissing('user');

        return $member;
    }

    /**
     * @throws PortalLoginException
     * @throws PortalPinException
     */
    private function assertPin(Member $member, string $pin): void
    {
        $user = $member->user;

        if ($user === null) {
            throw PortalLoginException::unknownPhone();
        }

        if ($user->portal_pin_locked_until !== null && $user->portal_pin_locked_until->isFuture()) {
            throw PortalPinException::locked(max(1, $user->portal_pin_locked_until->diffInSeconds(now())));
        }

        if (! $user->hasPortalPin()) {
            throw PortalPinException::setupRequired();
        }

        $valid = false;
        try {
            $valid = Hash::check($pin, (string) $user->portal_pin);
        } catch (\Exception) {
            $valid = false;
        }

        if (! $valid) {
            $attempts = (int) $user->portal_pin_attempts + 1;
            $lockedUntil = $attempts >= self::PIN_MAX_ATTEMPTS
                ? now()->addMinutes(self::PIN_LOCK_MINUTES)
                : null;

            $user->forceFill([
                'portal_pin_attempts' => $lockedUntil !== null ? 0 : $attempts,
                'portal_pin_locked_until' => $lockedUntil,
            ])->save();

            if ($lockedUntil !== null) {
                throw PortalPinException::locked(self::PIN_LOCK_MINUTES * 60);
            }

            throw PortalPinException::invalid();
        }

        if ((int) $user->portal_pin_attempts !== 0 || $user->portal_pin_locked_until !== null) {
            $user->forceFill([
                'portal_pin_attempts' => 0,
                'portal_pin_locked_until' => null,
            ])->save();
        }
    }

    private function storePin(User $user, string $pin): void
    {
        $user->forceFill([
            'portal_pin' => $pin,
            'portal_pin_attempts' => 0,
            'portal_pin_locked_until' => null,
        ])->save();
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
