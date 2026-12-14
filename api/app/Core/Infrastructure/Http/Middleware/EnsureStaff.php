<?php

declare(strict_types=1);

namespace App\Core\Infrastructure\Http\Middleware;

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the staff API surface: only User (staff) tokens may pass. Member
 * portal tokens resolve to Member models and are rejected with 403 before
 * any controller assumes a staff user. Paired with EnsureMember on the
 * portal routes so the two token populations never cross.
 */
class EnsureStaff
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

        if (! $user instanceof User || $user->role?->slug === Role::MEMBER) {
            abort(403, 'This action is unauthorized.');
        }

        return $next($request);
    }
}
