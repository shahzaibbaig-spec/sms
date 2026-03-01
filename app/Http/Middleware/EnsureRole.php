<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        if ((bool) ($user->is_super_user ?? false)) {
            return $next($request);
        }

        $spatieRoleMatch = method_exists($user, 'hasAnyRole') && $user->hasAnyRole($roles);
        if ($spatieRoleMatch) {
            return $next($request);
        }

        $currentRole = $user->role instanceof UserRole ? $user->role->value : strtolower((string) $user->role);

        $allowedRoles = collect($roles)->map(static fn (string $role): string => strtolower($role))->all();

        if (! in_array($currentRole, $allowedRoles, true) || ! in_array($currentRole, UserRole::values(), true)) {
            abort(Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
