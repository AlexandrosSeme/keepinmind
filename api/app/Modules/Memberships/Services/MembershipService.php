<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Finance\Services\InvoiceService;
use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Members\Repositories\Contracts\MemberRepositoryContract;
use App\Modules\Memberships\Domain\MembershipRules;
use App\Modules\Memberships\DTOs\MembershipPurchaseData;
use App\Modules\Memberships\Events\MembershipCancelled;
use App\Modules\Memberships\Events\MembershipExpired;
use App\Modules\Memberships\Events\MembershipFrozen;
use App\Modules\Memberships\Events\MembershipPurchased;
use App\Modules\Memberships\Events\MembershipUnfrozen;
use App\Modules\Memberships\Models\Enums\MembershipStatus;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Models\MembershipPlan;
use App\Modules\Memberships\Repositories\Contracts\MembershipPlanRepositoryContract;
use App\Modules\Memberships\Repositories\Contracts\MembershipRepositoryContract;
use App\Modules\Settings\Services\SettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Application service orchestrating the membership lifecycle. Business rules
 * live in MembershipRules (domain) and are enforced here within database
 * transactions.
 */
class MembershipService
{
    public function __construct(
        private readonly MembershipRepositoryContract $memberships,
        private readonly MembershipPlanRepositoryContract $plans,
        private readonly MemberRepositoryContract $members,
        private readonly InvoiceService $invoices,
        private readonly SettingsService $settings,
    ) {}

    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return $this->memberships->paginate($params);
    }

    public function findById(int $id): Membership
    {
        $membership = $this->memberships->findById($id);

        if ($membership === null) {
            throw DomainRuleViolationException::because('Membership not found.');
        }

        return $membership;
    }

    /**
     * Purchases (or renews) a membership for a member. The start date is
     * derived from the renewal rules unless explicitly supplied.
     */
    public function purchase(MembershipPurchaseData $data, int $userId): Membership
    {
        $member = $this->members->findById($data->memberId);

        if ($member === null) {
            throw DomainRuleViolationException::because('Member not found.');
        }

        if ($member->status === MemberStatus::Blacklisted) {
            throw DomainRuleViolationException::because('Blacklisted members cannot purchase memberships.');
        }

        $plan = $data->planId !== null ? $this->resolvePlan($data->planId) : null;

        if ($plan === null && ($data->startsAt === null || $data->endsAt === null)) {
            throw DomainRuleViolationException::because('Custom memberships need a start date and an end date.');
        }

        $current = $this->memberships->liveForMember($member->id);
        $startsAt = $this->resolveStart($data->startsAt, $current);
        $endsAt = $this->resolveEnd($data->endsAt, $startsAt, $plan?->duration_days ?? 1);
        $status = MembershipRules::statusForDates($startsAt, $endsAt);

        $membership = DB::transaction(function () use ($member, $plan, $startsAt, $endsAt, $status, $userId): Membership {
            $membership = $this->memberships->create([
                'member_id' => $member->id,
                'plan_id' => $plan?->id,
                'status' => $status->value,
                'starts_at' => $startsAt->toDateString(),
                'ends_at' => $endsAt->toDateString(),
                'price_cents' => $plan?->price_cents ?? 0,
                'vat_rate' => $plan?->vat_rate ?? 0,
                'created_by' => $userId,
            ]);

            if ($plan !== null) {
                $invoice = $this->invoices->issueForMembership($membership, $plan, $userId);
                MembershipPurchased::dispatch($membership, $invoice);
            }

            return $membership;
        });

        return $membership->load(['member', 'plan']);
    }

    /**
     * Renewal: same flow as purchase, defaulting to the existing plan and
     * starting right after the current membership ends.
     */
    public function renew(int $membershipId, ?int $planId, int $userId): Membership
    {
        $membership = $this->findById($membershipId);
        $nextPlanId = $planId ?? $membership->plan_id;

        if ($nextPlanId === null) {
            throw DomainRuleViolationException::because('Choose a package to renew this membership.');
        }

        return $this->purchase(
            new MembershipPurchaseData($membership->member_id, $nextPlanId),
            $userId,
        );
    }

    public function freeze(Membership $membership): Membership
    {
        if ($membership->status !== MembershipStatus::Active) {
            throw DomainRuleViolationException::because('Only active memberships can be frozen.');
        }

        $plan = $this->resolvePlan($membership->plan_id);
        $remaining = MembershipRules::remainingFreezeDays($plan->freeze_days_allowed, $membership->freeze_days_used);

        if ($remaining < 1) {
            throw DomainRuleViolationException::because(sprintf('This plan allows %d freeze days and they have all been used.', $plan->freeze_days_allowed));
        }

        $membership = $this->memberships->update($membership, [
            'status' => MembershipStatus::Frozen->value,
            'frozen_at' => CarbonImmutable::today()->toDateString(),
        ]);

        MembershipFrozen::dispatch($membership);

        return $membership;
    }

    public function unfreeze(Membership $membership): Membership
    {
        if ($membership->status !== MembershipStatus::Frozen) {
            throw DomainRuleViolationException::because('This membership is not frozen.');
        }

        $plan = $this->resolvePlan($membership->plan_id);
        $remaining = MembershipRules::remainingFreezeDays($plan->freeze_days_allowed, $membership->freeze_days_used);
        $extension = MembershipRules::freezeExtension($membership->frozen_at, $remaining, CarbonImmutable::today());

        $membership = $this->memberships->update($membership, [
            'status' => MembershipStatus::Active->value,
            'frozen_at' => null,
            'freeze_days_used' => $membership->freeze_days_used + $extension,
            'ends_at' => CarbonImmutable::parse($membership->ends_at->toDateString())->addDays($extension)->toDateString(),
        ]);

        MembershipUnfrozen::dispatch($membership);

        return $membership;
    }

    public function cancel(Membership $membership, ?string $reason = null): Membership
    {
        if (! $membership->status->isLive()) {
            throw DomainRuleViolationException::because('Only live memberships can be cancelled.');
        }

        $membership = $this->memberships->update($membership, [
            'status' => MembershipStatus::Cancelled->value,
            'cancelled_at' => CarbonImmutable::today()->toDateString(),
            'notes' => trim(($membership->notes ?? '')."\nCancelled".($reason !== null ? ': '.$reason : '')),
        ]);

        MembershipCancelled::dispatch($membership);

        return $membership;
    }

    /**
     * Manager correction of the end date (audit-noted).
     */
    public function adjustEnd(Membership $membership, string $newEndsAt, ?string $note, int $userId): Membership
    {
        if ($membership->status === MembershipStatus::Cancelled) {
            throw DomainRuleViolationException::because('Cancelled memberships cannot be adjusted.');
        }

        $startsAt = CarbonImmutable::parse($membership->starts_at->toDateString());
        $endsAt = CarbonImmutable::parse($newEndsAt)->startOfDay();

        if ($endsAt->lt($startsAt)) {
            throw DomainRuleViolationException::because('The end date cannot be before the start date.');
        }

        $status = $membership->status === MembershipStatus::Frozen && ! $endsAt->lt(CarbonImmutable::today())
            ? MembershipStatus::Frozen
            : MembershipRules::statusForDates($startsAt, $endsAt);

        return $this->memberships->update($membership, [
            'status' => $status->value,
            'ends_at' => $endsAt->toDateString(),
            'notes' => trim(($membership->notes ?? '').sprintf("\n[adjusted by #%d] %s", $userId, $note ?? '')),
        ]);
    }

    /**
     * Scheduled expiry transition — returns the memberships that were marked.
     *
     * @return array<int, Membership>
     */
    public function expireDue(): array
    {
        $expired = [];

        foreach ($this->memberships->markExpiredUpTo(CarbonImmutable::today()->toDateString()) as $entry) {
            MembershipExpired::dispatch($entry['membership']);
            $expired[] = $entry['membership'];
        }

        return $expired;
    }

    /**
     * @return Collection<int, Membership>
     */
    public function expiringSoon(): Collection
    {
        $days = \App\Modules\Memberships\Support\ExpiringSoon::days();

        if ($days < 1) {
            return collect();
        }

        return $this->memberships->expiringBetween(
            CarbonImmutable::today()->toDateString(),
            CarbonImmutable::today()->addDays($days)->toDateString(),
        );
    }

    private function resolvePlan(?int $planId): MembershipPlan
    {
        if ($planId === null) {
            throw DomainRuleViolationException::because('This membership has no package.');
        }

        $plan = $this->plans->findById($planId);

        if ($plan === null || ! $plan->is_active) {
            throw DomainRuleViolationException::because('Membership plan not found or inactive.');
        }

        return $plan;
    }

    private function resolveStart(?CarbonImmutable $explicit, ?Membership $current): CarbonImmutable
    {
        if ($explicit !== null) {
            $allowOverlap = $this->settings->getBool('memberships.allow_overlap');

            if (! $allowOverlap && $current !== null && $explicit->lte(CarbonImmutable::parse($current->ends_at->toDateString()))) {
                throw DomainRuleViolationException::because(sprintf(
                    'The member already holds a membership until %s. Overlapping purchases are disabled.',
                    $current->ends_at->toDateString(),
                ));
            }

            return CarbonImmutable::parse($explicit->toDateString());
        }

        return MembershipRules::resolveStartDate($current?->ends_at);
    }

    private function resolveEnd(?CarbonImmutable $explicit, CarbonImmutable $startsAt, int $durationDays): CarbonImmutable
    {
        $endsAt = $explicit !== null
            ? CarbonImmutable::parse($explicit->toDateString())
            : MembershipRules::computeEndsAt($startsAt, $durationDays);

        if ($endsAt->lt($startsAt)) {
            throw DomainRuleViolationException::because('The end date cannot be before the start date.');
        }

        return $endsAt;
    }
}
