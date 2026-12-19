<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Modules\Attendance\Models\Visit;
use App\Modules\Classes\Services\ClassBookingService;
use App\Modules\Finance\Models\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Members\Models\Member;
use App\Modules\Notifications\Models\Announcement;
use App\Modules\Notifications\Support\AnnouncementAudience;
use App\Modules\Classes\Repositories\Contracts\ClassSessionRepositoryContract;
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
    ) {}

    /**
     * The portal home payload: profile, current membership and open debts.
     *
     * @return array<string, mixed>
     */
    public function summary(Member $member): array
    {
        $member->loadMissing('currentMembership.plan');

        $open = Invoice::query()
            ->where('member_id', $member->id)
            ->whereIn('status', InvoiceStatus::openStatuses())
            ->whereColumn('paid_cents', '<', 'total_cents');

        $debtCents = (int) (clone $open)->sum(DB::raw('total_cents - paid_cents'));
        $debtOverdue = (clone $open)
            ->whereDate('due_date', '<', today()->toDateString())
            ->exists();

        return [
            'member' => $member,
            'membership' => $member->currentMembership,
            'debt_cents' => $debtCents,
            'debt_overdue' => $debtOverdue,
            'visits_count' => Visit::query()->where('member_id', $member->id)->count(),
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

        return Announcement::query()
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->whereNull('published_at')->orWhere('published_at', '<=', now());
            })
            ->orderByDesc('published_at')
            ->get()
            ->filter(fn (Announcement $announcement) => AnnouncementAudience::visibleTo($member, $announcement))
            ->take($limit)
            ->values()
            ->all();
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
