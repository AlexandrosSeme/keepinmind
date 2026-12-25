<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Repositories\Contracts\MemberRepositoryContract;
use App\Modules\Notifications\Channels\SmsSender;
use App\Modules\Portal\Exceptions\PortalOtpException;
use App\Modules\Portal\Models\PortalOtpCode;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Phone sign-in for the member portal.
 *
 * The phone number is the member's primary identity in the gym, but knowing
 * a number is not proof of owning it. When SMS is configured (SMS_DRIVER=http
 * with an endpoint, or the log driver in development), a 6-digit code is sent
 * and must be verified before a portal token is issued. Email + password
 * remains the preferred path for members who have set one up.
 */
final class PortalOtpService
{
    public const CODE_TTL_SECONDS = 300;

    public const RESEND_SECONDS = 60;

    public const MAX_PER_HOUR = 5;

    public const MAX_ATTEMPTS = 5;

    public function __construct(
        private readonly MemberRepositoryContract $members,
        private readonly SmsSender $sms,
        private readonly SettingsService $settings,
    ) {}

    /**
     * Whether an SMS can actually leave the building. The log driver is a
     * legitimate development driver (the code lands in the application log);
     * in production it would silently swallow the code, so it counts as
     * unconfigured there.
     */
    public function smsConfigured(): bool
    {
        $driver = (string) config('sms.driver', 'log');

        return match ($driver) {
            'http' => filled(config('sms.http.endpoint')),
            'log' => ! app()->isProduction(),
            default => false,
        };
    }

    /**
     * Phone sign-in asks for an SMS code only when the gym turns it on and
     * an SMS provider is actually configured. PIN login stays the default.
     */
    public function otpRequired(): bool
    {
        return $this->settings->getBool('portal.phone_otp') && $this->smsConfigured();
    }

    /**
     * @return array{expires_in: int, resend_in: int, phone: string}
     *
     * @throws PortalOtpException
     */
    public function request(string $phone, Request $request): array
    {
        $member = $this->resolveMember($phone);

        if (! $this->smsConfigured()) {
            throw PortalOtpException::smsUnavailable();
        }

        $normalized = $this->normalize($member->user?->phone ?? $phone);

        $last = PortalOtpCode::query()
            ->where('phone', $normalized)
            ->where('purpose', 'login')
            ->latest('id')
            ->first();

        if ($last !== null) {
            $elapsed = now()->getTimestamp() - $last->created_at->getTimestamp();

            if ($elapsed < self::RESEND_SECONDS) {
                throw PortalOtpException::throttled(self::RESEND_SECONDS - $elapsed);
            }
        }

        $hourly = PortalOtpCode::query()
            ->where('phone', $normalized)
            ->where('purpose', 'login')
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($hourly >= self::MAX_PER_HOUR) {
            throw PortalOtpException::throttled(3600);
        }

        // A new code supersedes every earlier outstanding code for the phone.
        PortalOtpCode::query()
            ->where('phone', $normalized)
            ->where('purpose', 'login')
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = (string) random_int(100000, 999999);

        $record = PortalOtpCode::query()->create([
            'user_id' => $member->user?->id,
            'phone' => $normalized,
            'purpose' => 'login',
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addSeconds(self::CODE_TTL_SECONDS),
            'ip' => $request->ip(),
        ]);

        try {
            $this->sms->send(
                (string) $member->user?->phone,
                sprintf(
                    '%s: ο κωδικός σύνδεσης είναι %s. Λήγει σε 5 λεπτά. Μην τον κοινοποιήσετε.',
                    (string) config('app.name'),
                    $code,
                ),
            );
        } catch (\Throwable $exception) {
            $record->delete();
            report($exception);

            throw PortalOtpException::smsFailed();
        }

        return [
            'expires_in' => self::CODE_TTL_SECONDS,
            'resend_in' => self::RESEND_SECONDS,
            'phone' => $this->mask($normalized),
        ];
    }

    /**
     * @return array{member: Member, user: \App\Modules\Identity\Models\User}
     *
     * @throws PortalOtpException
     */
    public function verify(string $phone, string $code): array
    {
        $member = $this->resolveMember($phone);
        $normalized = $this->normalize($member->user?->phone ?? $phone);

        $record = PortalOtpCode::query()
            ->where('phone', $normalized)
            ->where('purpose', 'login')
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($record === null) {
            throw PortalOtpException::invalidCode();
        }

        if ($record->isExpired()) {
            $record->update(['consumed_at' => now()]);

            throw PortalOtpException::invalidCode();
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            $record->update(['consumed_at' => now()]);

            throw PortalOtpException::tooManyAttempts();
        }

        if (! Hash::check($code, $record->code_hash)) {
            $record->increment('attempts');

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                $record->update(['consumed_at' => now()]);
            }

            throw PortalOtpException::invalidCode();
        }

        $record->update(['consumed_at' => now()]);

        $user = $member->user;
        $user?->forceFill([
            'phone_verified_at' => now(),
            'last_sign_in_at' => now(),
        ])->save();

        return ['member' => $member, 'user' => $user];
    }

    /**
     * @throws PortalOtpException
     */
    private function resolveMember(string $phone): Member
    {
        $member = $this->members->findByPhone($phone);

        if ($member === null || $member->user === null) {
            throw PortalOtpException::unknownPhone();
        }

        if ($member->status === MemberStatus::Blacklisted) {
            throw PortalOtpException::blacklisted();
        }

        if (! $member->user->is_active) {
            throw PortalOtpException::inactive();
        }

        return $member;
    }

    /**
     * Digits only, with the Greek country code when the local 10-digit form
     * was typed. Stored in this canonical form so +30 697… and 697… match.
     */
    public function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 12 && str_starts_with($digits, '30')) {
            return $digits;
        }

        if (strlen($digits) === 10) {
            return '30'.$digits;
        }

        return $digits;
    }

    private function mask(string $digits): string
    {
        if (strlen($digits) < 6) {
            return $digits;
        }

        return substr($digits, 0, 4)
            .str_repeat('*', max(0, strlen($digits) - 6))
            .substr($digits, -2);
    }
}
