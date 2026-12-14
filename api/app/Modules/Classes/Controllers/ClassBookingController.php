<?php

declare(strict_types=1);

namespace App\Modules\Classes\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Classes\Requests\BookSessionRequest;
use App\Modules\Classes\Requests\UpdateBookingStatusRequest;
use App\Modules\Classes\Resources\ClassBookingResource;
use App\Modules\Classes\Services\ClassBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClassBookingController extends Controller
{
    public function __construct(
        private readonly ClassBookingService $bookings,
    ) {}

    public function book(BookSessionRequest $request, int $sessionId): JsonResponse
    {
        $booking = $this->bookings->book(
            $sessionId,
            (int) $request->validated('member_id'),
            $request->validated('notes'),
        );

        return $this->created(new ClassBookingResource(
            $booking->loadMissing(['session.classType', 'member.user']),
        ));
    }

    public function cancel(int $bookingId): JsonResponse
    {
        $booking = $this->bookings->cancel($bookingId);

        return $this->ok(new ClassBookingResource(
            $booking->loadMissing(['session.classType', 'member.user']),
        ));
    }

    public function updateStatus(UpdateBookingStatusRequest $request, int $bookingId): JsonResponse
    {
        $booking = $this->bookings->markOutcome($bookingId, $request->string('status')->toString());

        return $this->ok(new ClassBookingResource(
            $booking->loadMissing(['session.classType', 'member.user']),
        ));
    }

    public function indexForMember(Request $request, int $memberId): AnonymousResourceCollection
    {
        return ClassBookingResource::collection(
            $this->bookings->bookingsForMember($memberId),
        );
    }
}
