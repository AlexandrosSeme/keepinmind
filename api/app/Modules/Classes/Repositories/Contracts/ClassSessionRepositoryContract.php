<?php

declare(strict_types=1);

namespace App\Modules\Classes\Repositories\Contracts;

use App\Modules\Classes\Models\ClassBooking;
use App\Modules\Classes\Models\ClassSession;
use Illuminate\Support\Collection;

interface ClassSessionRepositoryContract
{
    /**
     * Sessions between the given datetimes, eager-loaded for the calendar.
     *
     * @return Collection<int, ClassSession>
     */
    public function between(string $from, string $to): Collection;

    /**
     * Upcoming (scheduled, future) sessions.
     *
     * @return Collection<int, ClassSession>
     */
    public function upcoming(int $limit = 10): Collection;

    public function findById(int $id): ?ClassSession;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): ClassSession;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(ClassSession $session, array $attributes): ClassSession;

    public function findBooking(int $bookingId): ?ClassBooking;

    public function bookingFor(int $sessionId, int $memberId): ?ClassBooking;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createBooking(array $attributes): ClassBooking;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateBooking(ClassBooking $booking, array $attributes): ClassBooking;

    /**
     * Bookings of a member (optionally filtered by status), newest first.
     *
     * @return Collection<int, ClassBooking>
     */
    public function bookingsForMember(int $memberId, ?string $status = null): Collection;
}
