<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Support;

use App\Modules\Members\Models\Member;
use App\Modules\Notifications\Models\Announcement;

/** Member groups a portal announcement can target. */
final class AnnouncementAudience
{
    public const ALL = 'all';

    public const ACTIVE = 'active';

    public const EXPIRING = 'expiring';

    public const EXPIRED = 'expired';

    public const PENDING = 'pending';

    public const SUBSCRIPTION = 'subscription';

    public const HOURLY = 'hourly';

    public const KIDS = 'kids';

    public const NEW = 'new';

    public const NEW_MEMBER_DAYS = 30;

    /** @var list<string> */
    public const KEYS = [
        self::ALL,
        self::ACTIVE,
        self::EXPIRING,
        self::EXPIRED,
        self::PENDING,
        self::SUBSCRIPTION,
        self::HOURLY,
        self::KIDS,
        self::NEW,
    ];

    /**
     * @param  array<int, mixed>|null  $audiences
     * @return list<string>
     */
    public static function normalize(?array $audiences, ?string $legacy = null): array
    {
        $values = [];
        foreach ($audiences ?? [] as $value) {
            if (is_string($value) && $value !== '') {
                $values[] = $value;
            }
        }

        if ($values === [] && is_string($legacy) && $legacy !== '') {
            $values[] = $legacy === Announcement::AUDIENCE_MEMBERS ? self::ALL : $legacy;
        }

        $values = array_values(array_unique($values));
        if ($values === [] || in_array(self::ALL, $values, true) || in_array(Announcement::AUDIENCE_MEMBERS, $values, true)) {
            return [self::ALL];
        }

        if (in_array(Announcement::AUDIENCE_STAFF, $values, true)) {
            return [Announcement::AUDIENCE_STAFF];
        }

        return array_values(array_filter($values, fn (string $value) => in_array($value, self::KEYS, true))) ?: [self::ALL];
    }

    /**
     * @param  list<string>  $audiences
     */
    public static function matches(Member $member, array $audiences): bool
    {
        $audiences = self::normalize($audiences);
        if (in_array(Announcement::AUDIENCE_STAFF, $audiences, true)) {
            return false;
        }
        if (in_array(self::ALL, $audiences, true)) {
            return true;
        }

        foreach ($audiences as $audience) {
            if (self::memberMatches($member, $audience)) {
                return true;
            }
        }

        return false;
    }

    public static function visibleTo(Member $member, Announcement $announcement): bool
    {
        if ($announcement->audience === Announcement::AUDIENCE_STAFF && ($announcement->audiences === null || $announcement->audiences === [])) {
            return false;
        }

        return self::matches($member, self::normalize($announcement->audiences, $announcement->audience));
    }

    public static function recipientCount(array $audiences): int
    {
        $audiences = self::normalize($audiences);
        if (in_array(Announcement::AUDIENCE_STAFF, $audiences, true)) {
            return 0;
        }

        return Member::query()
            ->with('currentMembership.plan')
            ->get()
            ->filter(fn (Member $member) => self::matches($member, $audiences))
            ->count();
    }

    private static function memberMatches(Member $member, string $audience): bool
    {
        $member->loadMissing('currentMembership.plan');
        $pending = $member->awaitingPortalApproval();
        $status = self::subscriptionStatus($member);

        return match ($audience) {
            self::PENDING => $pending,
            self::ACTIVE => ! $pending && $status === 'active',
            self::EXPIRING => ! $pending && $status === 'expiring_soon',
            self::EXPIRED => ! $pending && ($status === 'expired' || $status === null),
            self::SUBSCRIPTION, self::HOURLY, self::KIDS => $member->currentMembership?->plan?->category?->value === $audience,
            self::NEW => self::isNewMember($member),
            default => false,
        };
    }

    public static function isNewMember(Member $member): bool
    {
        $joined = $member->joined_at ?? $member->created_at;
        if ($joined === null) {
            return false;
        }

        return $joined->toDateString() >= today()->subDays(self::NEW_MEMBER_DAYS)->toDateString();
    }

    private static function subscriptionStatus(Member $member): ?string
    {
        $membership = $member->currentMembership;
        if ($membership === null || $membership->ends_at === null) {
            return null;
        }

        if ($membership->ends_at->toDateString() < today()->toDateString()) {
            return 'expired';
        }

        $daysLeft = (int) today()->diffInDays($membership->ends_at, false);

        return \App\Modules\Memberships\Support\ExpiringSoon::matches($daysLeft)
            ? 'expiring_soon'
            : 'active';
    }
}
