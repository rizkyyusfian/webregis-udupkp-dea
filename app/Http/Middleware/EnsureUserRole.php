<?php

namespace App\Http\Middleware;

use App\Domain\Accounts\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $expectedRole = UserRole::tryFrom($role);
        $user = $request->user();
        $actualRole = $user?->role;

        abort_unless($expectedRole && $user?->is_active && $actualRole === $expectedRole, Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
