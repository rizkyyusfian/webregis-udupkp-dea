<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Accounts\Services\LoginCredentialVerifier;
use App\Domain\Accounts\Services\LoginThrottleKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginParticipantRequest;
use App\Http\Requests\Auth\RegisterParticipantRequest;
use App\Models\Consent;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

final class ParticipantAuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 900;

    public function showRegistration(): View
    {
        return view('auth.register');
    }

    public function register(RegisterParticipantRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::query()->create([
                'nip' => $request->validated('nip'),
                'password' => Hash::make($request->validated('password')),
                'peran' => UserRole::Participant,
                'aktif' => true,
                'password_diubah_pada' => now(),
            ]);
            Consent::create(['pengguna_id' => $user->id, 'jenis' => 'privacy', 'versi_teks' => '1.0', 'disetujui_pada' => now()]);

            return $user;
        });

        Auth::login($user);
        $this->establishSession($request);

        return redirect()->route('participant.dashboard');
    }

    public function showLogin(): View
    {
        return view('auth.participant-login');
    }

    public function login(LoginParticipantRequest $request, LoginCredentialVerifier $verifier): RedirectResponse
    {
        $credentials = $request->validated();
        $key = $this->throttleKey($request, $credentials['nip']);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($key), 'Terlalu banyak percobaan masuk. Silakan coba kembali dalam 15 menit.');
        }

        $user = User::query()
            ->where('nip', $credentials['nip'])
            ->first();

        if (! $verifier->matches($user, UserRole::Participant, $credentials['password'])) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'credentials' => 'NIP atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($key);
        Auth::login($user);
        $this->establishSession($request);

        return redirect()->intended(route('participant.dashboard'));
    }

    private function throttleKey(Request $request, string $nip): string
    {
        return LoginThrottleKey::for(UserRole::Participant, $nip, (string) $request->ip());
    }

    private function establishSession(Request $request): void
    {
        $request->session()->regenerate();
        $request->session()->put([
            'authenticated_at' => now()->timestamp,
            'last_activity_at' => now()->timestamp,
        ]);
    }
}
