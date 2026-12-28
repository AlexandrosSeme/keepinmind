<?php

declare(strict_types=1);

namespace App\Modules\Portal\Middleware;

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\PortalDevice;
use App\Modules\Portal\Services\PortalAuthService;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the member portal endpoints. The authenticated Sanctum token belongs
 * to a User with the `member` role. The middleware resolves the member profile
 * and exposes it as the request user so the portal controllers work with the
 * domain Member model.
 */
class EnsureMember
{
    public function __construct(
        private readonly PortalAuthService $auth,
    ) {}

    /**
     * @throws AuthenticationException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException('Unauthenticated.');
        }

        if (! $user instanceof User || $user->role?->slug !== Role::MEMBER || ! $user->tokenCan('portal')) {
            abort(403, 'This action is unauthorized.');
        }

        $member = $user->member;

        if (! $member instanceof Member) {
            abort(403, 'This action is unauthorized.');
        }

        // Keep the identity user available for token operations (logout) while
        // the portal controllers continue to receive the Member profile.
        $request->attributes->set('portal_user', $user);
        $request->setUserResolver(fn () => $member);

        $device = PortalDevice::query()
            ->where('member_id', $member->id)
            ->where('token_id', $user->currentAccessToken()?->id)
            ->first();

        if ($device !== null && $device->isPending()) {
            $device = $this->auth->trustFirstDevice($device);
        }

        $request->attributes->set('portal_device', $device);

        if ($device !== null && ! $device->isApproved() && ! $this->allowedWhilePending($request)) {
            return response()->json([
                'message' => 'Reception must approve this phone before the portal opens.',
                'code' => 'device_pending',
            ], 403);
        }

        return $next($request);
    }

    private function allowedWhilePending(Request $request): bool
    {
        $name = (string) $request->route()?->getName();

        return in_array($name, [
            'api.portal.logout',
            'api.portal.me',
            'api.portal.devices.index',
            'api.portal.pin.change',
        ], true);
    }
}
