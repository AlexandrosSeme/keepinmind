<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Controllers;

use App\Core\Domain\ValueObjects\Money;
use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Memberships\Models\MembershipPlan;
use App\Modules\Memberships\Requests\StorePlanRequest;
use App\Modules\Memberships\Requests\UpdatePlanRequest;
use App\Modules\Memberships\Resources\MembershipPlanResource;
use App\Modules\Memberships\Services\MembershipPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MembershipPlanController extends Controller
{
    public function __construct(
        private readonly MembershipPlanService $plans,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $includeInactive = $request->boolean('include_inactive');

        return MembershipPlanResource::collection($this->plans->list($includeInactive));
    }

    public function store(StorePlanRequest $request): JsonResponse
    {
        $plan = $this->plans->create($this->withCents($request));

        return $this->created(new MembershipPlanResource($plan));
    }

    public function show(MembershipPlan $plan): JsonResponse
    {
        return $this->ok(new MembershipPlanResource($plan));
    }

    public function update(UpdatePlanRequest $request, MembershipPlan $plan): JsonResponse
    {
        $plan = $this->plans->update($plan, $this->withCents($request));

        return $this->ok(new MembershipPlanResource($plan));
    }

    public function destroy(MembershipPlan $plan): JsonResponse
    {
        $this->plans->deactivate($plan);

        return $this->noContent();
    }

    /**
     * Converts the decimal price from the UI into integer cents.
     *
     * @return array<string, mixed>
     */
    private function withCents(StorePlanRequest|UpdatePlanRequest $request): array
    {
        $data = $request->validated();
        $data['price_cents'] = Money::fromDecimal((string) $data['price'])->cents;
        unset($data['price']);

        return $data;
    }
}
