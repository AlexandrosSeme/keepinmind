<?php

declare(strict_types=1);

namespace App\Modules\Classes\Repositories\Eloquent;

use App\Modules\Classes\Models\ClassBooking;
use App\Modules\Classes\Models\ClassSession;
use App\Modules\Classes\Repositories\Contracts\ClassSessionRepositoryContract;
use Illuminate\Support\Collection;

class ClassSessionRepository implements ClassSessionRepositoryContract
{
    public function between(string $from, string $to): Collection
    {
        return ClassSession::query()
            ->with(['classType', 'trainer', 'bookings.member.user'])
            ->whereBetween('starts_at', [$from, $to])
            ->orderBy('starts_at')
            ->get();
    }

    public function upcoming(int $limit = 10): Collection
    {
        return ClassSession::query()
            ->with(['classType', 'trainer'])
            ->where('status', 'scheduled')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit($limit)
            ->get();
    }

    public function findById(int $id): ?ClassSession
    {
        return ClassSession::query()->with(['classType', 'trainer', 'bookings.member.user'])->find($id);
    }

    public function create(array $attributes): ClassSession
    {
        return ClassSession::query()->create($attributes);
    }

    public function update(ClassSession $session, array $attributes): ClassSession
    {
        $session->fill($attributes)->save();

        return $session->refresh();
    }

    public function findBooking(int $bookingId): ?ClassBooking
    {
        return ClassBooking::query()->with(['session.classType', 'member.user'])->find($bookingId);
    }

    public function bookingFor(int $sessionId, int $memberId): ?ClassBooking
    {
        return ClassBooking::query()
            ->where('class_session_id', $sessionId)
            ->where('member_id', $memberId)
            ->first();
    }

    public function createBooking(array $attributes): ClassBooking
    {
        return ClassBooking::query()->create($attributes);
    }

    public function updateBooking(ClassBooking $booking, array $attributes): ClassBooking
    {
        $booking->fill($attributes)->save();

        return $booking->refresh();
    }

    public function bookingsForMember(int $memberId, ?string $status = null): Collection
    {
        return ClassBooking::query()
            ->with(['session.classType', 'session.trainer', 'member.user'])
            ->where('member_id', $memberId)
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->orderByDesc('booked_at')
            ->get();
    }
}
