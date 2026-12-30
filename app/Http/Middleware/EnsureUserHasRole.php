<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Unauthorized account access.');
        }

        $allowedRoles = array_map(fn (string $role) => UserRole::from($role), $roles);

        if (! $user->hasRole(...$allowedRoles)) {
            abort(403, 'You do not have permission to access this portal.');
        }

        return $next($request);
    }
}
