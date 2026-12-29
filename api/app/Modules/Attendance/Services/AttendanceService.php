<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Attendance\Events\MemberCheckedIn;
use App\Modules\Attendance\Models\Enums\EntranceType;
use App\Modules\Attendance\Models\Enums\EntranceValidationStatus;
use App\Modules\Attendance\Models\Enums\VisitMethod;
use App\Modules\Attendance\Models\EntranceLog;
use App\Modules\Attendance\Models\Visit;
use App\Modules\Attendance\Repositories\Contracts\EntranceLogRepositoryContract;
use App\Modules\Attendance\Repositories\Contracts\VisitRepositoryContract;
use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Repositories\Contracts\MemberRepositoryContract;
use App\Modules\Memberships\Domain\MembershipRules;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Models\Enums\MembershipStatus;
use App\Modules\Memberships\Repositories\Contracts\MembershipRepositoryContract;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Check-in / check-out orchestration. Entry is validated against the
 * membership rules (active status, grace window) and the gym capacity.
 * A door scan (method "qr") accepts only a short-lived signed portal
 * token. Permanent identifiers (member code, uuid, card number) stay
 * available for manual and card check-in at reception.
 */
class AttendanceService
{
    /** Minutes a check-in still counts as inside. After this a new scan is a new visit. */
    public const PRESENCE_MINUTES = 90;

    /** Seconds in which the same rejection is the same door read, not a new attempt. */
    public const REJECTION_REPEAT_SECONDS = 120;

    public function __construct(
        private readonly VisitRepositoryContract $visits,
        private readonly MemberRepositoryContract $members,
        private readonly MembershipRepositoryContract $memberships,
        private readonly EntranceLogRepositoryContract $entranceLogRepository,
        private readonly SettingsService $settings,
        private readonly QrTokenService $qrTokens,
    ) {}

    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return $this->visits->paginate($params);
    }

    /**
     * @return Collection<int, Visit>
     */
    public function openVisits(): Collection
    {
        return $this->visits->openVisits();
    }

    public function entranceLogs(QueryParameters $params): LengthAwarePaginator
    {
        return $this->entranceLogRepository->paginate($params);
    }

    public function checkIn(string $code, VisitMethod $method, int $userId): Visit
    {
        $trimmed = trim($code);

        // Door scans accept only a rotating portal token. A photo of a
        // member id, a printed card or an old link must not check anyone in.
        if ($this->qrTokens->isRotatingToken($trimmed)) {
            try {
                $member = $this->qrTokens->resolve($trimmed);
            } catch (DomainRuleViolationException $exception) {
                $known = $this->qrTokens->memberFromSignedToken($trimmed);
                if ($known !== null) {
                    $this->rejectMember($known, $exception->getMessage(), VisitMethod::Qr);
                }

                $this->rejectAnonymous($trimmed, $exception->getMessage(), VisitMethod::Qr);
            }
            $method = VisitMethod::Qr;
        } elseif ($this->qrTokens->isGymCode($trimmed)) {
            // The static entrance code is the members' app counterpart —
            // scanning it at the staff kiosk would be a mix-up, not a
            // member check-in.
            $message = sprintf(
                'This is the gym entrance code — members scan it in the %s app to check in.',
                (string) config('app.name'),
            );
            $this->rejectAnonymous($trimmed, $message, $method);
        } elseif ($method === VisitMethod::Qr) {
            $message = 'This QR code is not an entry pass. Ask the member to open the app and show the live code.';
            $this->rejectAnonymous($trimmed, $message, $method);
        } else {
            $member = $this->members->findByCode($trimmed);
        }

        if ($member === null) {
            $message = 'No member found for this code.';
            $this->rejectAnonymous($trimmed, $message, $method);
        }

        return $this->checkInMember($member, $method, $userId);
    }

    /**
     * Record a check-in for a known member — the single entry point shared
     * by the staff kiosk (code resolved above) and the member portal
     * (self-scan of the gym entrance code). Both paths validate the same
     * domain rules and write the same Visit record.
     */
    public function checkInMember(Member $member, VisitMethod $method, ?int $userId): Visit
    {
        // Two scanners or two open staff windows can post the same door read
        // together. Without a lock both requests can see "not inside yet" and
        // write two valid entrances for one arrival.
        $lock = Cache::lock('attendance:check-in:'.$member->id, 15);

        try {
            return $lock->block(8, fn () => $this->admitMember($member, $method, $userId));
        } catch (LockTimeoutException) {
            throw DomainRuleViolationException::because('Check-in is already being processed.');
        }
    }

    private function admitMember(Member $member, VisitMethod $method, ?int $userId): Visit
    {
        if ($member->status === MemberStatus::Blacklisted) {
            $message = sprintf('%s is blacklisted and cannot enter.', $member->first_name.' '.$member->last_name);
            $this->rejectEntrance($member, null, $message, $method, 'blacklisted');
        }

        if (! $member->isCardActive()) {
            $message = sprintf('%s has a cancelled card and cannot enter.', $member->first_name.' '.$member->last_name);
            $this->rejectEntrance($member, null, $message, $method);
        }

        $openVisit = $this->visits->openVisitForMember($member->id);
        if ($openVisit !== null) {
            $stillInside = $openVisit->checked_in_at !== null
                && $openVisit->checked_in_at->gte(now()->subMinutes(self::PRESENCE_MINUTES));
            if ($stillInside) {
                // Repeat scans while the member is still inside are ignored.
                // A second visit or an invalid entrance would inflate the live
                // feed and the day's check-in counts.
                return $openVisit;
            }

            // Members rarely scan out. After the presence window the previous
            // stay is closed so a later visit the same day can be recorded.
            $this->visits->closeOpenVisitsForMember($member->id);
        }

        $graceDays = $this->settings->getBool('attendance.grace_period_enabled')
            ? $this->settings->getInt('attendance.grace_period_days')
            : 0;
        $membership = $this->memberships->liveForMember($member->id, $graceDays);

        if ($membership === null || ! MembershipRules::admitsOnDate($membership->status, $membership->ends_at, today(), $graceDays)) {
            $message = sprintf('%s has no valid membership for entry.', $member->first_name.' '.$member->last_name);
            $this->rejectEntrance($member, $membership, $message, $method);
        }

        if ($membership->status === MembershipStatus::Frozen) {
            $message = sprintf('%s has a frozen membership and cannot enter.', $member->first_name.' '.$member->last_name);
            $this->rejectEntrance($member, $membership, $message, $method);
        }

        if (
            $this->settings->getBool('attendance.capacity_limit_enabled')
            && $this->visits->countOpenVisits() >= $this->settings->getInt('attendance.max_concurrent_visits')
        ) {
            $message = 'The gym is at maximum capacity right now.';
            $this->rejectEntrance($member, $membership, $message, $method);
        }

        $daysLeft = (int) today()->diffInDays($membership->ends_at, false);
        $validationStatus = \App\Modules\Memberships\Support\ExpiringSoon::matches($daysLeft)
            ? EntranceValidationStatus::ExpiringSoon
            : EntranceValidationStatus::Valid;
        $validationMessage = $validationStatus === EntranceValidationStatus::ExpiringSoon
            ? 'Subscription expires within 14 days.'
            : 'Active subscription.';

        $this->recordEntrance(
            $member,
            $membership,
            $validationStatus,
            $validationMessage,
            $method,
            $this->subscriptionStatus($membership),
        );

        $visit = $this->visits->create([
            'member_id' => $member->id,
            'membership_id' => $membership->id,
            'method' => $method->value,
            'checked_in_at' => now()->toDateTimeString(),
            'created_by' => $userId,
        ]);

        MemberCheckedIn::dispatch($visit->load('member'));

        return $visit;
    }

    /**
     * Records a rejection once. A second scan of the same refusal within
     * two minutes is the door reader firing again, so the live feed keeps
     * the first row only. The kiosk still receives the same refusal.
     */
    private function rejectEntrance(
        Member $member,
        ?Membership $membership,
        string $message,
        VisitMethod $method,
        ?string $memberStatus = null,
    ): never {
        if (! $this->repeatedRejection($member, $message)) {
            $this->recordEntrance($member, $membership, EntranceValidationStatus::Invalid, $message, $method, $memberStatus);
        }

        throw DomainRuleViolationException::because($message);
    }

    private function repeatedRejection(Member $member, string $message): bool
    {
        $last = EntranceLog::query()
            ->where('member_id', $member->id)
            ->orderByDesc('id')
            ->first();

        return $last !== null
            && $last->validation_status === EntranceValidationStatus::Invalid
            && $last->validation_message === $message
            && $last->created_at !== null
            && $last->created_at->gte(now()->subSeconds(self::REJECTION_REPEAT_SECONDS));
    }

    /** Same refusal for a known member, including a QR token that failed before admission. */
    private function rejectMember(Member $member, string $message, VisitMethod $method): never
    {
        $this->withCheckInLock('attendance:check-in:'.$member->id, function () use ($member, $message, $method): void {
            $this->rejectEntrance($member, null, $message, $method);
        });
    }

    /**
     * Unknown or unreadable codes have no member row. The same scanned text
     * within two minutes keeps the first rejection only.
     */
    private function rejectAnonymous(string $code, string $message, VisitMethod $method): never
    {
        $this->withCheckInLock('attendance:check-in:code:'.sha1($code), function () use ($code, $message, $method): void {
            $key = 'attendance:reject-code:'.sha1($code);
            if (Cache::add($key, 1, self::REJECTION_REPEAT_SECONDS)) {
                $this->recordEntrance(null, null, EntranceValidationStatus::Invalid, $message, $method);
            }

            throw DomainRuleViolationException::because($message);
        });
    }

    /**
     * @param  callable(): never  $callback
     */
    private function withCheckInLock(string $key, callable $callback): never
    {
        $lock = Cache::lock($key, 15);

        try {
            $lock->block(8, $callback);
        } catch (LockTimeoutException) {
            throw DomainRuleViolationException::because('Check-in is already being processed.');
        }
    }

    /**
     * Writes an insert-only entrance audit row (valid or rejected).
     */
    private function recordEntrance(
        ?Member $member,
        ?Membership $membership,
        EntranceValidationStatus $status,
        string $message,
        VisitMethod $method,
        ?string $memberStatus = null,
    ): void {
        $this->entranceLogRepository->create([
            'member_id' => $member?->id,
            'membership_id' => $membership?->id,
            'member_name' => $member ? trim($member->first_name.' '.$member->last_name) : null,
            'member_phone' => $member?->phone,
            'member_status' => $memberStatus ?? $member?->status->value,
            'validation_status' => $status->value,
            'validation_message' => $message,
            'entrance_type' => EntranceType::fromVisitMethod($method)->value,
            'created_at' => now(),
        ]);
    }

    private function subscriptionStatus(Membership $membership): string
    {
        if ($membership->ends_at->toDateString() < today()->toDateString()) {
            return 'expired';
        }

        $daysLeft = (int) today()->diffInDays($membership->ends_at, false);

        return \App\Modules\Memberships\Support\ExpiringSoon::matches($daysLeft)
            ? 'expiring_soon'
            : 'active';
    }

    public function checkOut(int $memberId): Visit
    {
        $visit = $this->visits->openVisitForMember($memberId);

        if ($visit === null) {
            throw DomainRuleViolationException::because('This member is not checked in.');
        }

        return $this->visits->update($visit, [
            'checked_out_at' => now()->toDateTimeString(),
        ]);
    }

    /**
     * @return array{visits_today: int, currently_inside: int}
     */
    public function todayStats(): array
    {
        return [
            'visits_today' => Visit::query()->whereDate('checked_in_at', today())->count(),
            'currently_inside' => $this->visits->countOpenVisits(),
        ];
    }
}
