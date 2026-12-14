<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Controllers;

use App\Core\Audit\Services\AuditTrail;
use App\Core\Shared\Http\Controllers\Controller;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Memberships\DTOs\MembershipPurchaseData;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Requests\AdjustMembershipRequest;
use App\Modules\Memberships\Requests\CancelMembershipRequest;
use App\Modules\Memberships\Requests\PurchaseMembershipRequest;
use App\Modules\Memberships\Requests\RenewMembershipRequest;
use App\Modules\Memberships\Resources\MembershipResource;
use App\Modules\Memberships\Services\MembershipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MembershipController extends Controller
{
    public function __construct(
        private readonly MembershipService $memberships,
        private readonly AuditTrail $audit,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $params = QueryParameters::fromRequest($request, 'created_at', ['status', 'member_id', 'plan_id', 'from', 'to']);

        return MembershipResource::collection($this->memberships->paginate($params));
    }

    public function show(Membership $membership): JsonResponse
    {
        return $this->ok(new MembershipResource($membership->loadMissing(['member.user', 'plan'])));
    }

    public function purchase(PurchaseMembershipRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $membership = $this->memberships->purchase(
            MembershipPurchaseData::fromArray($validated),
            (int) $request->user()->id,
        );

        return $this->created(new MembershipResource($membership));
    }

    public function renew(RenewMembershipRequest $request, Membership $membership): JsonResponse
    {
        $membership = $this->memberships->renew(
            $membership->id,
            $request->integer('plan_id') > 0 ? $request->integer('plan_id') : null,
            (int) $request->user()->id,
        );

        return $this->created(new MembershipResource($membership));
    }

    public function freeze(Request $request, Membership $membership): JsonResponse
    {
        $membership = $this->memberships->freeze($membership);

        $this->audit->record(
            'membership.frozen',
            Membership::class,
            (int) $membership->id,
            ['member_id' => (int) $membership->member_id],
            $request,
        );

        return $this->ok(new MembershipResource($membership->loadMissing(['member.user', 'plan'])));
    }

    public function unfreeze(Request $request, Membership $membership): JsonResponse
    {
        $membership = $this->memberships->unfreeze($membership);

        $this->audit->record(
            'membership.unfrozen',
            Membership::class,
            (int) $membership->id,
            ['member_id' => (int) $membership->member_id],
            $request,
        );

        return $this->ok(new MembershipResource($membership->loadMissing(['member.user', 'plan'])));
    }

    public function cancel(CancelMembershipRequest $request, Membership $membership): JsonResponse
    {
        $membership = $this->memberships->cancel($membership, $request->string('reason')->toString());

        $this->audit->record(
            'membership.cancelled',
            Membership::class,
            (int) $membership->id,
            ['member_id' => (int) $membership->member_id],
            $request,
        );

        return $this->ok(new MembershipResource($membership->loadMissing(['member.user', 'plan'])));
    }

    public function adjust(AdjustMembershipRequest $request, Membership $membership): JsonResponse
    {
        $membership = $this->memberships->adjustEnd(
            $membership,
            $request->string('ends_at')->toString(),
            $request->string('notes')->toString(),
            (int) $request->user()->id,
        );

        $this->audit->record(
            'membership.adjusted',
            Membership::class,
            (int) $membership->id,
            ['member_id' => (int) $membership->member_id],
            $request,
        );

        return $this->ok(new MembershipResource($membership->loadMissing(['member.user', 'plan'])));
    }
}
