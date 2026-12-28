<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Domain;

use App\Modules\Memberships\Models\Enums\MembershipStatus;
use Carbon\CarbonInterface;
use Carbon\CarbonImmutable;

/**
 * Pure domain rules for the membership lifecycle. No framework, no database.
 */
final class MembershipRules
{
    /**
     * A membership becomes active on its start date and expires after
     * duration days (freeze days extend the end date).
     */
    public static function computeEndsAt(CarbonInterface $startsAt, int $durationDays): CarbonImmutable
    {
        return CarbonImmutable::parse($startsAt->toDateString())->addDays($durationDays)->subDay();
    }

    /**
     * Purchase start rule: a new membership normally starts today; when the
     * member already holds a live membership, the renewal must start the day
     * after it ends (unless overlaps are explicitly allowed).
     */
    public static function resolveStartDate(?CarbonInterface $currentEndsAt): CarbonImmutable
    {
        $today = CarbonImmutable::today();

        if ($currentEndsAt !== null && $currentEndsAt->gte($today)) {
            return CarbonImmutable::parse($currentEndsAt->toDateString())->addDay();
        }

        return $today;
    }

    /**
     * How many freeze days remain available on this membership.
     */
    public static function remainingFreezeDays(int $freezeDaysAllowed, int $freezeDaysUsed): int
    {
        return max(0, $freezeDaysAllowed - $freezeDaysUsed);
    }

    /**
     * When a membership is unfrozen, its end date is extended by the days the
     * member actually stayed frozen — capped by the remaining allowance.
     */
    public static function freezeExtension(CarbonInterface $frozenAt, int $remainingAllowance, CarbonInterface $unfrozenAt): int
    {
        // abs() because Carbon 3 diffInDays is signed.
        $elapsed = abs((int) CarbonImmutable::parse($unfrozenAt->toDateString())
            ->diffInDays(CarbonImmutable::parse($frozenAt->toDateString())));

        return min(max(1, $elapsed), max(1, $remainingAllowance));
    }

    /**
     * Whether the membership is usable for gym entry today (grace days allow
     * a short window after the nominal end date).
     */
    public static function admitsOnDate(MembershipStatus $status, CarbonInterface $endsAt, CarbonInterface $date, int $graceDays = 0): bool
    {
        if (! in_array($status, [MembershipStatus::Active, MembershipStatus::Frozen], true)) {
            return false;
        }

        if ($status === MembershipStatus::Frozen) {
            return false;
        }

        $cutOff = CarbonImmutable::parse($endsAt->toDateString())->addDays($graceDays);

        return CarbonImmutable::parse($date->toDateString())->lte($cutOff);
    }

    /**
     * Whether the stored status should transition to expired.
     */
    public static function shouldExpire(MembershipStatus $status, CarbonInterface $endsAt): bool
    {
        return in_array($status, [MembershipStatus::Active, MembershipStatus::Frozen], true)
            && $endsAt->isPast();
    }

    /**
     * Status from the membership window. A start after today stays pending;
     * an end already before today is expired; otherwise the membership is active.
     */
    public static function statusForDates(
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        ?CarbonInterface $today = null,
    ): MembershipStatus {
        $day = CarbonImmutable::parse(($today ?? CarbonImmutable::today())->toDateString());
        $start = CarbonImmutable::parse($startsAt->toDateString());
        $end = CarbonImmutable::parse($endsAt->toDateString());

        if ($start->gt($day)) {
            return MembershipStatus::Pending;
        }

        if ($end->lt($day)) {
            return MembershipStatus::Expired;
        }

        return MembershipStatus::Active;
    }
}
