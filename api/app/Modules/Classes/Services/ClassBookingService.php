<?php

declare(strict_types=1);

namespace App\Modules\Classes\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Modules\Classes\Events\MemberBookedSession;
use App\Modules\Classes\Models\ClassBooking;
use App\Modules\Classes\Models\Enums\BookingStatus;
use App\Modules\Classes\Models\Enums\SessionStatus;
use App\Modules\Classes\Repositories\Contracts\ClassSessionRepositoryContract;
use App\Modules\Members\Repositories\Contracts\MemberRepositoryContract;
use App\Modules\Memberships\Domain\MembershipRules;
use App\Modules\Memberships\Repositories\Contracts\MembershipRepositoryContract;
use App\Modules\Settings\Services\SettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ClassBookingService
{
    public function __construct(
        private readonly ClassSessionRepositoryContract $sessions,
        private readonly MemberRepositoryContract $members,
        private readonly MembershipRepositoryContract $memberships,
        private readonly SettingsService $settings,
    ) {}

    /**
     * Books a member into a session.
     */
    public function book(int $sessionId, int $memberId, ?string $notes = null): ClassBooking
    {
        $session = $this->sessions->findById($sessionId);

        if ($session === null || $session->status !== SessionStatus::Scheduled) {
            throw DomainRuleViolationException::because('The session is not available for booking.');
        }

        if ($session->starts_at->isPast()) {
            throw DomainRuleViolationException::because('This session has already started.');
        }

        $member = $this->members->findById($memberId);

        if ($member === null) {
            throw DomainRuleViolationException::because('Member not found.');
        }

        if ($this->settings->getBool('classes.require_membership')) {
            $membership = $this->memberships->liveForMember($member->id);

            if ($membership === null || ! MembershipRules::admitsOnDate($membership->status, $membership->ends_at, today())) {
                throw DomainRuleViolationException::because(sprintf('%s needs a valid membership to book classes.', $member->first_name.' '.$member->last_name));
            }
        }

        if ($this->sessions->bookingFor($sessionId, $member->id) !== null) {
            throw DomainRuleViolationException::because(sprintf('%s is already booked into this session.', $member->first_name.' '.$member->last_name));
        }

        if ($session->spotsLeft() < 1) {
            throw DomainRuleViolationException::because('This session is fully booked.');
        }

        $booking = $this->sessions->createBooking([
            'class_session_id' => $session->id,
            'member_id' => $member->id,
            'status' => BookingStatus::Booked->value,
            'notes' => $notes,
            'booked_at' => now()->toDateTimeString(),
        ]);

        MemberBookedSession::dispatch($booking, $session);

        return $booking->load(['session.classType', 'member']);
    }

    /**
     * Cancels a booking if the configured cutoff allows it.
     */
    public function cancel(int $bookingId): ClassBooking
    {
        $booking = $this->sessions->findBooking($bookingId);

        if ($booking === null || $booking->status !== BookingStatus::Booked) {
            throw DomainRuleViolationException::because('This booking cannot be cancelled.');
        }

        $cutoffHours = $this->settings->getBool('classes.cancel_cutoff_enabled')
            ? $this->settings->getInt('classes.cancel_min_hours')
            : 0;
        $deadline = CarbonImmutable::parse($booking->session->starts_at->toDateTimeString())->subHours($cutoffHours);

        if (CarbonImmutable::now()->gte($deadline)) {
            throw DomainRuleViolationException::because(sprintf(
                'Bookings can only be cancelled up to %d hours before the session starts.',
                $cutoffHours,
            ));
        }

        return $this->sessions->updateBooking($booking, [
            'status' => BookingStatus::Cancelled->value,
            'cancelled_at' => now()->toDateTimeString(),
        ]);
    }

    /**
     * Marks the attendance outcome of a booking (attended / no-show).
     */
    public function markOutcome(int $bookingId, string $outcome): ClassBooking
    {
        $booking = $this->sessions->findBooking($bookingId);

        if ($booking === null || ! in_array($booking->status->value, [BookingStatus::Booked->value], true)) {
            throw DomainRuleViolationException::because('This booking cannot be updated.');
        }

        if ($booking->session->starts_at->isFuture()) {
            throw DomainRuleViolationException::because('The session has not started yet.');
        }

        return $this->sessions->updateBooking($booking, [
            'status' => $outcome === 'attended' ? BookingStatus::Attended->value : BookingStatus::NoShow->value,
        ]);
    }

    /**
     * @return Collection<int, ClassBooking>
     */
    public function bookingsForMember(int $memberId): Collection
    {
        return $this->sessions->bookingsForMember($memberId);
    }

    public function findBooking(int $bookingId): ClassBooking
    {
        $booking = $this->sessions->findBooking($bookingId);

        if ($booking === null) {
            throw DomainRuleViolationException::because('Booking not found.');
        }

        return $booking;
    }
}
