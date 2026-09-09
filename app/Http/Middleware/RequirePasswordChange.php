<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->wajib_ganti_password && ! $request->routeIs('password.change.*', 'logout')) {
            return redirect()->route('password.change.edit');
        }

        return $next($request);
    }
}
