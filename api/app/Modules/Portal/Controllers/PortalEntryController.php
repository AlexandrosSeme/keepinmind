<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Attendance\Models\Enums\VisitMethod;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Attendance\Services\QrTokenService;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Requests\PortalEntryScanRequest;
use App\Modules\Portal\Resources\PortalVisitResource;
use Illuminate\Http\JsonResponse;

/**
 * Member self check-in ("scan to enter"): the member scans the static
 * gym-entrance QR code (posted at the door) with the portal app and the
 * visit is recorded through the same attendance rules and Visit record as
 * a staff-kiosk scan.
 */
class PortalEntryController extends Controller
{
    public function __construct(
        private readonly QrTokenService $qrTokens,
        private readonly AttendanceService $attendance,
    ) {}

    public function scan(PortalEntryScanRequest $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $code = $request->string('code')->trim()->toString();

        // Only the gym's own signed entrance code admits a self check-in —
        // member codes and rotating MEL1 tokens are for the staff kiosk.
        $this->qrTokens->assertValidGymCode($code);

        $visit = $this->attendance->checkInMember($member, VisitMethod::SelfScan, null);

        return $this->created(new PortalVisitResource($visit));
    }
}
