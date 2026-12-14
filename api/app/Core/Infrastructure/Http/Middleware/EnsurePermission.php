<?php

declare(strict_types=1);

namespace App\Core\Infrastructure\Http\Middleware;

use App\Modules\Identity\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authorizes the authenticated user against a named permission.
 *
 * Usage: ->middleware('permission:payments.create')
 *
 * Staff (User) tokens only: member-portal tokens resolve to Member models
 * which carry no permissions, so they are rejected before hasPermission().
 */
class EnsurePermission
{
    /**
     * @throws AuthenticationException
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException('Unauthenticated.');
        }

        if (! $user instanceof User) {
            abort(403, 'This action is unauthorized.');
        }

        if (! $user->hasPermission($permission)) {
            abort(403, 'This action is unauthorized.');
        }

        return $next($request);
    }
}
