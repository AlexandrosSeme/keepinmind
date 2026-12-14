<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Resources\PortalBookingResource;
use App\Modules\Portal\Services\PortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalBookingController extends Controller
{
    public function __construct(
        private readonly PortalService $portal,
    ) {}

    /**
     * The member's own bookings (upcoming first).
     */
    public function index(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $bookings = $member->bookings()
            ->with('session.classType', 'session.trainer')
            ->orderByDesc('booked_at')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => PortalBookingResource::collection($bookings)->resolve(),
        ]);
    }

    /**
     * Book a session as the signed-in member. Delegates to the same
     * ClassBookingService as the staff app: capacity, membership and
     * duplicate rules apply identically.
     *
     * @throws DomainRuleViolationException
     */
    public function store(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $data = $request->validate([
            'session_id' => ['required', 'integer', 'exists:class_sessions,id'],
        ]);

        $booking = $this->portal->book($member, (int) $data['session_id']);

        return $this->created(new PortalBookingResource($booking->loadMissing('session.classType', 'session.trainer')));
    }

    /**
     * Cancel one of the member's own bookings (cutoff rules still apply).
     *
     * @throws DomainRuleViolationException
     */
    public function destroy(Request $request, int $booking): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $cancelled = $this->portal->cancelBooking($member, $booking);

        return $this->ok(new PortalBookingResource($cancelled->loadMissing('session.classType', 'session.trainer')));
    }

    /** POST alias used by the PWA (avoids DELETE bodies on some clients). */
    public function cancel(Request $request, int $booking): JsonResponse
    {
        return $this->destroy($request, $booking);
    }
}
