<?php

namespace App\Http\Middleware;

use App\Domain\Accounts\Enums\UserRole;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class ExpireIdleSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $next($request);
        }

        $now = now()->timestamp;
        $authenticatedAt = $request->session()->get('authenticated_at');

        if (! is_numeric($authenticatedAt) || (int) $authenticatedAt <= 0 || (int) $authenticatedAt > $now) {
            return $this->expire($request, 'Sesi Anda tidak valid. Silakan masuk kembali.');
        }

        $authenticatedAt = (int) $authenticatedAt;
        $lastActivityAt = $this->lastActivityAt($request, $now);
        $idleLimit = max(1, (int) config('session.idle_timeout', 60)) * 60;
        $absoluteLimit = max(1, (int) config('session.absolute_lifetime', 720)) * 60;

        if (($now - $authenticatedAt) >= $absoluteLimit) {
            return $this->expire($request, 'Sesi Anda telah mencapai batas waktu 12 jam. Silakan masuk kembali.');
        }

        if (($now - $lastActivityAt) >= $idleLimit) {
            return $this->expire($request, 'Sesi Anda berakhir karena tidak aktif selama 60 menit. Silakan masuk kembali.');
        }

        $request->session()->put([
            'authenticated_at' => $authenticatedAt,
            'last_activity_at' => $now,
        ]);

        return $next($request);
    }

    private function lastActivityAt(Request $request, int $fallback): int
    {
        if (config('session.driver') !== 'database') {
            return (int) $request->session()->get('last_activity_at', $fallback);
        }

        $storedActivity = DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('id', $request->session()->getId())
            ->value('last_activity');

        return is_numeric($storedActivity)
            ? (int) $storedActivity
            : (int) $request->session()->get('last_activity_at', $fallback);
    }

    private function expire(Request $request, string $message): RedirectResponse
    {
        $loginRoute = $request->user()?->peran === UserRole::Admin
            ? 'admin.login'
            : 'participant.login';

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($loginRoute)->with('status', $message);
    }
}
