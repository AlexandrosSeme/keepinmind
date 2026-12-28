<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Modules\Attendance\Models\Visit;
use App\Modules\Classes\Services\ClassBookingService;
use App\Modules\Finance\Models\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Members\Models\Member;
use App\Modules\Notifications\Models\Announcement;
use App\Modules\Notifications\Services\AnnouncementService;
use App\Modules\Notifications\Support\AnnouncementAudience;
use App\Modules\Notifications\Support\WelcomeAnnouncement;
use App\Modules\Classes\Repositories\Contracts\ClassSessionRepositoryContract;
use App\Modules\Settings\Services\SettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Read models for the member portal: profile summary (membership, debts),
 * announcements feed, the bookable schedule and the member's visit history.
 * All writes (book / cancel) delegate to the existing domain services so
 * the portal enforces exactly the same rules as the staff app.
 */
class PortalService
{
    public function __construct(
        private readonly ClassSessionRepositoryContract $sessions,
        private readonly ClassBookingService $bookings,
        private readonly SettingsService $settings,
        private readonly AnnouncementService $announcements,
    ) {}

    /**
     * The portal home payload: profile, current membership and open debts.
     *
     * @return array<string, mixed>
     */
    public function summary(Member $member): array
    {
        $member->loadMissing('currentMembership.plan');

        $showDebts = $this->settings->getBool('portal.show_debts');
        $debtCents = 0;
        $debtOverdue = false;

        if ($showDebts) {
            $open = Invoice::query()
                ->where('member_id', $member->id)
                ->whereIn('status', InvoiceStatus::openStatuses())
                ->whereColumn('paid_cents', '<', 'total_cents');

            $debtCents = (int) (clone $open)->sum(DB::raw('total_cents - paid_cents'));
            $debtOverdue = (clone $open)
                ->whereDate('due_date', '<', today()->toDateString())
                ->exists();
        }

        return [
            'member' => $member,
            'membership' => $member->currentMembership,
            'show_debts' => $showDebts,
            'debt_cents' => $debtCents,
            'debt_overdue' => $debtOverdue,
            'visits_count' => Visit::query()->where('member_id', $member->id)->count(),
        ];
    }

    /**
     * Visit counts for the last N months, including months with no check-ins.
     *
     * @return array{months: list<array{month: string, count: int}>, this_month: int, total: int}
     */
    public function visitMonthlyStats(Member $member, int $months = 12): array
    {
        $start = CarbonImmutable::now()->startOfMonth()->subMonths($months - 1);
        $counts = [];

        for ($i = 0; $i < $months; $i++) {
            $counts[$start->addMonths($i)->format('Y-m')] = 0;
        }

        Visit::query()
            ->where('member_id', $member->id)
            ->where('checked_in_at', '>=', $start)
            ->get(['checked_in_at'])
            ->each(function (Visit $visit) use (&$counts): void {
                $key = $visit->checked_in_at?->format('Y-m');
                if ($key !== null && array_key_exists($key, $counts)) {
                    $counts[$key]++;
                }
            });

        $series = [];
        foreach ($counts as $month => $count) {
            $series[] = ['month' => $month, 'count' => $count];
        }

        return [
            'months' => $series,
            'this_month' => $counts[CarbonImmutable::now()->format('Y-m')] ?? 0,
            'total' => Visit::query()->where('member_id', $member->id)->count(),
        ];
    }

    /**
     * Active announcements addressed to members (or everyone), newest first.
     *
     * @return array<int, Announcement>
     */
    public function announcements(Member $member, int $limit = 50): array
    {
        $member->loadMissing('currentMembership.plan');
        $this->announcements->purgeExpired();
        WelcomeAnnouncement::ensure();

        $visible = Announcement::query()
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->whereNull('published_at')->orWhere('published_at', '<=', now());
            })
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('published_at')
            ->get()
            ->filter(fn (Announcement $announcement) => AnnouncementAudience::visibleTo($member, $announcement))
            ->values();

        $welcome = [];
        $rest = [];
        foreach ($visible as $announcement) {
            if ($announcement->kind === Announcement::KIND_WELCOME) {
                $welcome[] = WelcomeAnnouncement::personalize($announcement, $member);
                continue;
            }
            $rest[] = $announcement;
        }

        return array_slice([...$welcome, ...$rest], 0, $limit);
    }

    /**
     * Bookable sessions for the next N days (scheduled, not started).
     *
     * @return array<int, mixed>
     */
    public function schedule(int $days = 14): array
    {
        $from = CarbonImmutable::now()->startOfDay();
        $to = $from->addDays($days)->endOfDay();

        return $this->sessions
            ->between($from->toDateTimeString(), $to->toDateTimeString())
            ->filter(fn ($session) => $session->status->value === 'scheduled' && $session->starts_at->isFuture())
            ->sortBy('starts_at')
            ->values()
            ->all();
    }

    /**
     * Book a session as the signed-in member (same rules as staff booking).
     */
    public function book(Member $member, int $sessionId): mixed
    {
        return $this->bookings->book($sessionId, $member->id);
    }

    /**
     * Cancel one of the member's own bookings (cutoff rules still apply).
     */
    public function cancelBooking(Member $member, int $bookingId): mixed
    {
        $booking = $this->bookings->findBooking($bookingId);

        if ($booking->member_id !== $member->id) {
            abort(403, 'This action is unauthorized.');
        }

        return $this->bookings->cancel($bookingId);
    }
}
