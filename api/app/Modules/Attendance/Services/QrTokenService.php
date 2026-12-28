<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Repositories\Contracts\MemberRepositoryContract;
use Illuminate\Support\Facades\Date;

/**
 * Rotating entry QR tokens (portal) + the static gym-entrance code.
 *
 * A portal token is a stateless, HMAC-signed, short-lived string:
 *
 *     MEL1.<base64url(payload)>.<base64url(signature)>
 *
 * with payload {"i":<member id>,"e":<expiry unix ts>}. Because the token is
 * signed with a server-side secret and carries an expiry, a photo or
 * screenshot of a member's QR screen becomes worthless within minutes —
 * there is no database row to revoke, the clock does it. The door scan
 * accepts only this token. A printed card or a bare member id does not.
 *
 * The gym-entrance code is the static counterpart posted at the door:
 *
 *     MELG.<base64url(payload)>.<base64url(signature)>
 *
 * with payload {"g":true} and NO expiry — members scan it with the portal
 * app to check themselves in, so it must keep working while it hangs at
 * the entrance. It is still HMAC-signed: only this installation can mint
 * a code that the API accepts.
 */
final class QrTokenService
{
    /** Token prefix identifying the rotating scheme. */
    public const PREFIX = 'MEL1.';

    /** Prefix identifying the static gym-entrance code. */
    public const GYM_PREFIX = 'MELG.';

    /** Lower bound for the TTL (tokens shorter than this are impractical). */
    private const MIN_TTL = 30;

    public function __construct(
        private readonly MemberRepositoryContract $members,
    ) {}

    /**
     * Issue a fresh rotating token for the member.
     *
     * @return array{token: string, expires_at: string, ttl_seconds: int}
     */
    public function issue(Member $member): array
    {
        $ttl = max(self::MIN_TTL, (int) config('attendance.qr_token_ttl', 120));

        $expiresAt = Date::now()->addSeconds($ttl);

        $payload = self::base64UrlEncode((string) json_encode([
            'i' => $member->id,
            'e' => $expiresAt->getTimestamp(),
        ]));

        $token = self::PREFIX.$payload.'.'.self::base64UrlEncode(
            (string) hash_hmac('sha256', $payload, $this->secret(), true),
        );

        return [
            'token' => $token,
            'expires_at' => $expiresAt->toIso8601String(),
            'ttl_seconds' => $ttl,
        ];
    }

    /**
     * Does this scanned string carry the rotating-token prefix?
     */
    public function isRotatingToken(string $code): bool
    {
        return str_starts_with($code, self::PREFIX);
    }

    /**
     * The static gym-entrance code — printable, no expiry. Members scan it
     * with the portal app to record their check-in.
     *
     * @return array{code: string}
     */
    public function issueGymCode(): array
    {
        $payload = self::base64UrlEncode((string) json_encode(['g' => true]));

        return [
            'code' => self::GYM_PREFIX.$payload.'.'.self::base64UrlEncode(
                (string) hash_hmac('sha256', $payload, $this->secret(), true),
            ),
        ];
    }

    /**
     * Does this scanned string carry the static gym-entrance prefix?
     */
    public function isGymCode(string $code): bool
    {
        return str_starts_with($code, self::GYM_PREFIX);
    }

    /**
     * Verify that a scanned string is the genuine gym-entrance code of this
     * installation (signature check — no expiry by design).
     *
     * @throws DomainRuleViolationException when it is not the gym code
     */
    public function assertValidGymCode(string $code): void
    {
        if (! $this->isGymCode($code)) {
            throw DomainRuleViolationException::because('This is not the gym entrance QR code. Scan the code posted at the entrance.');
        }

        $body = substr($code, strlen(self::GYM_PREFIX));
        $parts = explode('.', $body);

        if (count($parts) !== 2) {
            throw DomainRuleViolationException::because('This gym entrance QR code is not valid — ask the reception to reprint it.');
        }

        [$payload, $signature] = $parts;

        $expected = self::base64UrlEncode((string) hash_hmac('sha256', $payload, $this->secret(), true));

        if (! hash_equals($expected, $signature)) {
            throw DomainRuleViolationException::because('This gym entrance QR code failed verification — ask the reception to reprint it.');
        }
    }

    /**
     * Validate and resolve a rotating token to its member.
     *
     * @throws DomainRuleViolationException on tampering, expiry or unknown member
     */
    public function resolve(string $token): Member
    {
        $decoded = $this->verifiedPayload($token);

        if ((int) $decoded['e'] < Date::now()->getTimestamp()) {
            throw DomainRuleViolationException::because('This QR code has expired — ask the member to refresh it in their app.');
        }

        $member = $this->members->findById((int) $decoded['i']);

        if ($member === null) {
            throw DomainRuleViolationException::because('No member found for this QR code.');
        }

        return $member;
    }

    /**
     * The member named by a genuine token, even after it has expired.
     * A tampered payload is ignored so the entrance log cannot be pointed
     * at someone else.
     */
    public function memberFromSignedToken(string $token): ?Member
    {
        try {
            $decoded = $this->verifiedPayload($token);
        } catch (DomainRuleViolationException) {
            return null;
        }

        return $this->members->findById((int) $decoded['i']);
    }

    /**
     * @return array{i: mixed, e: mixed}
     *
     * @throws DomainRuleViolationException on a malformed or unsigned token
     */
    private function verifiedPayload(string $token): array
    {
        $body = substr($token, strlen(self::PREFIX));
        $parts = explode('.', $body);

        if (count($parts) !== 2) {
            throw DomainRuleViolationException::because('This QR code is not valid.');
        }

        [$payload, $signature] = $parts;

        $expected = self::base64UrlEncode((string) hash_hmac('sha256', $payload, $this->secret(), true));

        if (! hash_equals($expected, $signature)) {
            throw DomainRuleViolationException::because('This QR code failed verification and cannot be used.');
        }

        /** @var array{ i?: mixed, e?: mixed }|null $decoded */
        $decoded = json_decode((string) self::base64UrlDecode($payload), true);

        if (! is_array($decoded) || ! isset($decoded['i'], $decoded['e'])) {
            throw DomainRuleViolationException::because('This QR code is not valid.');
        }

        return $decoded;
    }

    private function secret(): string
    {
        return (string) (config('attendance.qr_secret') ?: config('app.key'));
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): string|false
    {
        return base64_decode(strtr($value, '-_', '+/'), true);
    }
}
