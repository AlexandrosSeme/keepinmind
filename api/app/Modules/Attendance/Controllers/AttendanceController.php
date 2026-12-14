<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Attendance\Models\Enums\VisitMethod;
use App\Modules\Attendance\Requests\CheckInRequest;
use App\Modules\Attendance\Requests\CheckOutRequest;
use App\Modules\Attendance\Resources\EntranceLogResource;
use App\Modules\Attendance\Resources\VisitResource;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Attendance\Services\QrTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendance,
        private readonly QrTokenService $qrTokens,
    ) {}

    /**
     * The static gym-entrance code — print it and post it at the door so
     * members can scan-to-enter with the portal app.
     */
    public function gymCode(): JsonResponse
    {
        return response()->json([
            'data' => $this->qrTokens->issueGymCode(),
        ]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $params = QueryParameters::fromRequest($request, 'checked_in_at', ['member_id', 'open', 'from', 'to']);

        return VisitResource::collection($this->attendance->paginate($params));
    }

    public function open(Request $request): JsonResponse
    {
        return response()->json([
            'data' => [
                'visits' => VisitResource::collection($this->attendance->openVisits())->resolve(),
                'stats' => $this->attendance->todayStats(),
            ],
        ]);
    }

    /**
     * Insert-only entrance log (valid and rejected check-in attempts).
     */
    public function logs(Request $request): AnonymousResourceCollection
    {
        $params = QueryParameters::fromRequest($request, 'created_at', ['member_id', 'validation_status', 'entrance_type', 'from', 'to']);

        return EntranceLogResource::collection($this->attendance->entranceLogs($params));
    }

    public function checkIn(CheckInRequest $request): JsonResponse
    {
        $visit = $this->attendance->checkIn(
            $request->string('code')->toString(),
            VisitMethod::from($request->string('method')->toString()),
            (int) $request->user()->id,
        );

        return $this->created(new VisitResource($visit->loadMissing('member.user')));
    }

    public function checkOut(CheckOutRequest $request): JsonResponse
    {
        $visit = $this->attendance->checkOut((int) $request->integer('member_id'));

        return $this->ok(new VisitResource($visit->loadMissing('member.user')));
    }
}
