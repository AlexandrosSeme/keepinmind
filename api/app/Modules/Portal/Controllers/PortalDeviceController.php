<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Identity\Models\User;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\PortalDevice;
use App\Modules\Portal\Resources\PortalDeviceResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Self-service device management: members see which devices are signed into
 * their membership (and get a warning when one device also serves another
 * membership) and can sign out devices they no longer use.
 */
class PortalDeviceController extends Controller
{
    /**
     * @return AnonymousResourceCollection<PortalDeviceResource>
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var Member $member */
        $member = $request->user();
        /** @var User|null $user */
        $user = $request->attributes->get('portal_user');
        $clientDeviceId = trim((string) $request->query('device_id', ''));

        $devices = $member->portalDevices()
            ->orderByDesc('last_used_at')
            ->limit(20)
            ->get()
            ->each(function (PortalDevice $device) use ($user, $clientDeviceId): void {
                $device->is_current = $device->device_uuid === $clientDeviceId
                    || $device->token_id === $user?->currentAccessToken()?->id;

                $device->used_by_others = $device->isSharedWithOtherMember();
            });

        return PortalDeviceResource::collection($devices);
    }

    /**
     * Sign a device out: removes the device record and revokes the token
     * bound to it (the device's membership row re-registers on its next
     * login, so removal only clears visibility — it is not a ban).
     */
    public function destroy(Request $request, PortalDevice $device): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();
        /** @var User|null $user */
        $user = $request->attributes->get('portal_user');

        if ($device->member_id !== $member->id) {
            abort(403, 'This action is unauthorized.');
        }

        if ($device->token_id !== null && $device->token_id !== $user?->currentAccessToken()?->id) {
            $user?->tokens()->where('id', $device->token_id)->delete();
        }

        $device->delete();

        return $this->message('Device removed.');
    }
}
