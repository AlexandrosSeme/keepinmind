<?php

declare(strict_types=1);

namespace App\Modules\Members\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Members\Models\BodyMeasurement;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Requests\StoreMeasurementRequest;
use App\Modules\Members\Resources\BodyMeasurementResource;
use App\Modules\Members\Services\BodyMeasurementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Staff-facing body-measurement endpoints: view a member's history,
 * record a new entry (from a bioanalysis session or reception), delete
 * mistaken entries.
 */
class MeasurementController extends Controller
{
    public function __construct(
        private readonly BodyMeasurementService $measurements,
    ) {}

    public function indexForMember(Request $request, Member $member): AnonymousResourceCollection
    {
        return BodyMeasurementResource::collection(
            $this->measurements->listForMember($member),
        );
    }

    public function store(StoreMeasurementRequest $request, Member $member): JsonResponse
    {
        $measurement = $this->measurements->record(
            $member,
            $request->validated(),
            (int) $request->user()->id,
        );

        return $this->created(new BodyMeasurementResource($measurement));
    }

    public function destroy(Request $request, BodyMeasurement $measurement): JsonResponse
    {
        $this->measurements->delete($measurement);

        return $this->noContent();
    }
}
