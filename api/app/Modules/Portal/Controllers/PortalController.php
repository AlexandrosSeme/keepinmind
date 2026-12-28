<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Attendance\Services\QrTokenService;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\PortalDevice;
use App\Modules\Portal\Resources\PortalMemberResource;
use App\Modules\Portal\Services\PortalAuthService;
use App\Modules\Portal\Services\PortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    public function __construct(
        private readonly PortalService $portal,
        private readonly QrTokenService $qrTokens,
        private readonly PortalAuthService $auth,
    ) {}

    /**
     * The portal profile: member details, current membership and debts.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();
        $member->loadMissing(['user', 'currentMembership.plan']);

        $summary = $this->portal->summary($member);
        /** @var PortalDevice|null $device */
        $device = $request->attributes->get('portal_device');

        return response()->json([
            'data' => [
                'member' => (new PortalMemberResource($summary['member']->loadCount('visits')))->resolve(),
                'device' => $this->auth->devicePayload($device),
                'show_debts' => $summary['show_debts'],
                'debt_cents' => $summary['debt_cents'],
                'debt_overdue' => $summary['debt_overdue'],
                'visits_count' => $summary['visits_count'],
            ],
        ]);
    }

    /**
     * A fresh short-lived entry token for the member's QR screen. The
     * portal renders the token as a QR code and refreshes it before it
     * expires — photos of the screen stop working within minutes.
     */
    public function qrToken(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        return response()->json([
            'data' => $this->qrTokens->issue($member->loadMissing('currentMembership.plan')),
        ]);
    }

    /**
     * The member's visit history (check-ins), newest first.
     */
    public function visits(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        return response()->json([
            'data' => \App\Modules\Portal\Resources\PortalVisitResource::collection(
                $member->visits()->orderByDesc('checked_in_at')->limit(10)->get(),
            )->resolve(),
        ]);
    }

    /**
     * Monthly visit totals for the member reports screen.
     */
    public function visitStats(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        return response()->json([
            'data' => $this->portal->visitMonthlyStats($member),
        ]);
    }

    /**
     * Active announcements addressed to members.
     */
    public function announcements(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        return response()->json([
            'data' => \App\Modules\Portal\Resources\PortalAnnouncementResource::collection(
                $this->portal->announcements($member),
            )->resolve(),
        ]);
    }
}
