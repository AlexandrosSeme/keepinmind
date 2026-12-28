<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Memberships\Domain\MembershipRules;
use App\Modules\Memberships\Models\Enums\MembershipStatus;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class MembershipRulesTest extends TestCase
{
    #[Test]
    public function a_30_day_membership_starting_today_ends_in_29_days(): void
    {
        $startsAt = CarbonImmutable::parse('2026-11-10');

        $endsAt = MembershipRules::computeEndsAt($startsAt, 30);

        $this->assertSame('2026-12-09', $endsAt->toDateString());
    }

    #[Test]
    public function renewal_starts_the_day_after_the_current_membership_ends(): void
    {
        $currentEndsAt = CarbonImmutable::parse('2026-11-20');

        $this->assertSame(
            '2026-11-21',
            MembershipRules::resolveStartDate($currentEndsAt)->toDateString(),
        );
    }

    #[Test]
    public function fresh_purchase_starts_today_when_no_live_membership(): void
    {
        $this->assertTrue(MembershipRules::resolveStartDate(null)->isSameDay(CarbonImmutable::today()));
    }

    #[Test]
    public function freeze_extension_is_elapsed_days_capped_by_allowance(): void
    {
        $frozenAt = CarbonImmutable::parse('2026-11-01');

        // Frozen 10 days, 15 allowed -> 10 extension days.
        $this->assertSame(10, MembershipRules::freezeExtension($frozenAt, 15, CarbonImmutable::parse('2026-11-11')));
        // Frozen 20 days, 15 allowed -> capped at 15.
        $this->assertSame(15, MembershipRules::freezeExtension($frozenAt, 15, CarbonImmutable::parse('2026-11-21')));
        // Frozen same day -> at least 1 day.
        $this->assertSame(1, MembershipRules::freezeExtension($frozenAt, 15, CarbonImmutable::parse('2026-11-01')));
    }

    #[Test]
    public function active_membership_admits_within_grace_window(): void
    {
        $endsAt = CarbonImmutable::parse('2026-11-10');

        $this->assertTrue(MembershipRules::admitsOnDate(MembershipStatus::Active, $endsAt, CarbonImmutable::parse('2026-11-10'), 0));
        $this->assertFalse(MembershipRules::admitsOnDate(MembershipStatus::Active, $endsAt, CarbonImmutable::parse('2026-11-11'), 0));
        $this->assertTrue(MembershipRules::admitsOnDate(MembershipStatus::Active, $endsAt, CarbonImmutable::parse('2026-11-12'), 3));
    }

    #[Test]
    public function frozen_expired_and_cancelled_memberships_never_admit(): void
    {
        $endsAt = CarbonImmutable::today();

        $this->assertFalse(MembershipRules::admitsOnDate(MembershipStatus::Frozen, $endsAt, CarbonImmutable::today(), 3));
        $this->assertFalse(MembershipRules::admitsOnDate(MembershipStatus::Expired, $endsAt, CarbonImmutable::today(), 3));
        $this->assertFalse(MembershipRules::admitsOnDate(MembershipStatus::Cancelled, $endsAt, CarbonImmutable::today(), 3));
    }

    #[Test]
    public function status_follows_the_start_and_end_dates(): void
    {
        $today = CarbonImmutable::parse('2026-12-28');

        $this->assertSame(
            MembershipStatus::Pending,
            MembershipRules::statusForDates(CarbonImmutable::parse('2026-12-29'), CarbonImmutable::parse('2027-01-27'), $today),
        );
        $this->assertSame(
            MembershipStatus::Active,
            MembershipRules::statusForDates(CarbonImmutable::parse('2026-12-18'), CarbonImmutable::parse('2027-01-16'), $today),
        );
        $this->assertSame(
            MembershipStatus::Expired,
            MembershipRules::statusForDates(CarbonImmutable::parse('2026-11-18'), CarbonImmutable::parse('2026-12-17'), $today),
        );
        $this->assertSame(
            MembershipStatus::Active,
            MembershipRules::statusForDates($today, $today, $today),
        );
    }

    #[Test]
    public function should_expire_only_past_live_memberships(): void
    {
        $past = CarbonImmutable::parse('2026-11-01');
        $future = CarbonImmutable::today()->addDays(5);

        $this->assertTrue(MembershipRules::shouldExpire(MembershipStatus::Active, $past));
        $this->assertTrue(MembershipRules::shouldExpire(MembershipStatus::Frozen, $past));
        $this->assertFalse(MembershipRules::shouldExpire(MembershipStatus::Active, $future));
        $this->assertFalse(MembershipRules::shouldExpire(MembershipStatus::Cancelled, $past));
    }
}
