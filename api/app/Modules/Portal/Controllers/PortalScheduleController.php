<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\ClassWaitlist;
use App\Modules\Portal\Resources\PortalSessionResource;
use App\Modules\Portal\Services\PortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalScheduleController extends Controller
{
    public function __construct(
        private readonly PortalService $portal,
    ) {}

    /**
     * Bookable sessions for the next 14 days, with the member's own
     * bookings flagged so the UI can toggle Book ↔ Booked.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $sessions = $this->portal->schedule(days: 14);

        // Flag the member's active bookings on each session so the
        // resource can expose booked_by_me.
        $sessionIds = array_map(static fn ($session) => $session->id, $sessions);
        $myBookings = $member->bookings()
            ->whereIn('class_session_id', $sessionIds)
            ->where('status', 'booked')
            ->get();

        $waitlistedSessionIds = ClassWaitlist::query()
            ->where('member_id', $member->id)
            ->whereIn('class_session_id', $sessionIds)
            ->pluck('class_session_id')
            ->all();

        foreach ($sessions as $session) {
            $session->setRelation('bookings', $myBookings->where('class_session_id', $session->id)->values());
            $session->setAttribute('on_waitlist', in_array($session->id, $waitlistedSessionIds, true));
        }

        return response()->json([
            'data' => PortalSessionResource::collection($sessions)->resolve(),
        ]);
    }
}
