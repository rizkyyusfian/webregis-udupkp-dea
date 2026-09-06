<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChangePasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(ChangePasswordRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        DB::transaction(function () use ($request, $user, $audit): void {
            $user->update(['password' => $request->validated('password'), 'must_change_password' => false, 'password_changed_at' => now()]);
            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            }
            $audit->record($user, 'account.password_changed', $user);
        });
        $request->session()->regenerate();

        return redirect()->route($user->role->value === 'admin' ? 'admin.dashboard' : 'participant.dashboard')->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
