<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Requests\StoreMeasurementRequest;
use App\Modules\Members\Resources\BodyMeasurementResource;
use App\Modules\Members\Services\BodyMeasurementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Self-service progress tracking: a member can browse their measurement
 * history and log new entries from the portal (home scale, personal
 * bioanalysis). Entries are created for the authenticated member only.
 */
class PortalMeasurementController extends Controller
{
    public function __construct(
        private readonly BodyMeasurementService $measurements,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var Member $member */
        $member = $request->user();

        return BodyMeasurementResource::collection(
            $this->measurements->listForMember($member),
        );
    }

    public function store(StoreMeasurementRequest $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $measurement = $this->measurements->record($member, $request->validated(), null);

        return $this->created(new BodyMeasurementResource($measurement));
    }
}
