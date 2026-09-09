<?php

use App\Domain\Accounts\Enums\UserRole;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\ExpireIdleSession;
use App\Http\Middleware\NoStoreSensitiveResponse;
use App\Http\Middleware\RequirePasswordChange;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserRole::class,
            'idle' => ExpireIdleSession::class,
            'sensitive.no-store' => NoStoreSensitiveResponse::class,
            'password.changed' => RequirePasswordChange::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->routeIs('admin.*')
            ? route('admin.login')
            : route('participant.login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->peran === UserRole::Admin
            ? route('admin.dashboard')
            : route('participant.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['temporary_password', 'temporary_password_confirmation']);
    })->create();
