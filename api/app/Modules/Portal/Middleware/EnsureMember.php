<?php

declare(strict_types=1);

namespace App\Modules\Portal\Middleware;

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Members\Models\Member;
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

        return $next($request);
    }
}
