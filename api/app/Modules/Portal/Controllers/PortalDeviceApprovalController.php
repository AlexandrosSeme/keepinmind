<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Resources\MemberResource;
use App\Modules\Portal\Models\PortalDevice;
use App\Modules\Portal\Services\PortalAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalDeviceApprovalController extends Controller
{
    public function __construct(
        private readonly PortalAuthService $auth,
    ) {}

    public function pending(): JsonResponse
    {
        $devices = PortalDevice::query()
            ->with('member.user')
            ->where('status', PortalDevice::STATUS_PENDING)
            ->orderByDesc('last_used_at')
            ->limit(50)
            ->get()
            ->map(fn (PortalDevice $device): array => [
                'id' => $device->id,
                'member_id' => $device->member_id,
                'member_name' => trim(($device->member?->first_name ?? '').' '.($device->member?->last_name ?? '')),
                'phone' => $device->member?->phone,
                'label' => $device->displayLabel(),
                'model' => $device->model,
                'platform' => $device->platform,
                'browser' => $device->browser,
                'device_uuid' => $device->device_uuid,
                'short_id' => $device->shortId(),
                'kind' => $this->auth->deviceKind($device),
                'last_used_at' => $device->last_used_at?->toIso8601String(),
            ])
            ->values();

        return response()->json(['data' => $devices]);
    }

    public function approve(Request $request, Member $member, PortalDevice $device): JsonResponse
    {
        $this->assertOwned($member, $device);
        $this->auth->approveDevice($device, (int) $request->user()->id);

        return $this->ok(new MemberResource(
            $member->fresh()?->loadMissing(['user', 'currentMembership.plan'])->load('portalDevices')
                ?? $member->loadMissing(['user', 'currentMembership.plan'])->load('portalDevices'),
        ));
    }

    public function reject(Member $member, PortalDevice $device): JsonResponse
    {
        $this->assertOwned($member, $device);
        $this->auth->rejectDevice($device);

        return $this->ok(new MemberResource(
            $member->fresh()?->loadMissing(['user', 'currentMembership.plan'])->load('portalDevices')
                ?? $member->loadMissing(['user', 'currentMembership.plan'])->load('portalDevices'),
        ));
    }

    private function assertOwned(Member $member, PortalDevice $device): void
    {
        if ((int) $device->member_id !== (int) $member->id) {
            abort(404);
        }
    }
}
