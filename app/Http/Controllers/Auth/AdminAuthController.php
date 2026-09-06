<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Accounts\Services\LoginCredentialVerifier;
use App\Domain\Accounts\Services\LoginThrottleKey;
use App\Domain\Audit\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

final class AdminAuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 900;

    public function showLogin(): View
    {
        return view('auth.admin-login');
    }

    public function login(Request $request, LoginCredentialVerifier $verifier, AuditLogger $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ]);
        $username = trim($credentials['username']);
        $key = LoginThrottleKey::for(UserRole::Admin, $username, (string) $request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($key), 'Terlalu banyak percobaan masuk. Silakan coba kembali dalam 15 menit.');
        }

        $user = User::query()
            ->where('username', $username)
            ->first();

        if (! $verifier->matches($user, UserRole::Admin, $credentials['password'])) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            $audit->record($user?->role === UserRole::Admin ? $user : null, 'admin.login_failed', $user?->role === UserRole::Admin ? $user : null, ['username' => $username]);

            throw ValidationException::withMessages([
                'credentials' => 'Nama pengguna atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($key);
        Auth::login($user);
        $audit->record($user, 'admin.login_succeeded', $user);
        $request->session()->regenerate();
        $request->session()->put([
            'authenticated_at' => now()->timestamp,
            'last_activity_at' => now()->timestamp,
        ]);

        return redirect()->intended(route('admin.dashboard'));
    }
}
