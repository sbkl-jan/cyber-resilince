<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $roles = collect($roles)
            ->flatMap(fn (string $role) => explode(',', $role))
            ->map(fn (string $role) => trim($role))
            ->filter()
            ->values()
            ->all();

        if (! $user) {
            abort(403, 'This action is not authorized.');
        }

        if (! $user->is_active) {
            abort(403, 'This action is not authorized.');
        }

        $userRoles = $user->roles()->pluck('roles.name')->all();
        if (count(array_intersect($roles, $userRoles)) === 0) {
            abort(403, 'This action is not authorized.');
        }

        return $next($request);
    }
}
